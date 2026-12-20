"""Train and compare the candidate models, then save the chosen one.

Usage:  python train.py <records.jsonl> <artifacts-folder>

Each record is one student in one course at the end of semester week 3, 5, 7, 9, 11 or 13
(OULAD courses placed on a 15-week timeline, see prepare_oulad.py).

Split: a time-based split, which is closer to real use than a random one.
  * training data : course presentations 2013B, 2013J and 2014B
  * test data     : presentation 2014J (a later semester the model never saw)

Candidates: Logistic Regression, Decision Tree, Random Forest and
XGBoost, each tried as is, with class weights and with SMOTE.
Selection: highest cross-validated accuracy, the measure the project set a target for
(at least 85%). Only when two models are within 0.001 of each other does the
one with the higher recall for at-risk students win. Recall is then protected
by the risk bands: a medium band below the 0.5 decision line still puts a
student on the advisor's list.
"""
import json
import sys
from datetime import datetime, timezone

import joblib
import matplotlib
import numpy as np
import pandas as pd
from imblearn.over_sampling import SMOTE
from imblearn.pipeline import Pipeline as ImbPipeline
from sklearn.ensemble import RandomForestClassifier
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import (accuracy_score, confusion_matrix, f1_score, precision_score,
                             recall_score, roc_auc_score, roc_curve)
from sklearn.model_selection import StratifiedGroupKFold, cross_val_predict, cross_validate
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import StandardScaler
from sklearn.tree import DecisionTreeClassifier
from xgboost import XGBClassifier

from features import FEATURES, LABELS, add_class_context, build_features, to_row

matplotlib.use("Agg")
import matplotlib.pyplot as plt  # noqa: E402

TEST_PRESENTATION = "2014J"
SEED = 42


def load(path):
    groups = {}
    with open(path) as f:
        for line in f:
            r = json.loads(line)
            groups.setdefault((r["module"], r["presentation"], r["current_week"]), []).append(r)
    rows, meta = [], []
    for recs in groups.values():          # one batch = one course at one week, as in the platform
        feats = [build_features(r) for r in recs]
        add_class_context(feats)
        for r, ft in zip(recs, feats):
            rows.append(to_row(ft))
            meta.append((r["module"], r["presentation"], r["id_student"], r["current_week"], r["at_risk"],
                         r["final_result"]))
    X = pd.DataFrame(rows, columns=FEATURES)
    m = pd.DataFrame(meta, columns=["module", "presentation", "id_student", "week", "y", "final_result"])
    return X, m


def candidates(pos_weight):
    lr = LogisticRegression(max_iter=2000, class_weight="balanced")
    dt = DecisionTreeClassifier(max_depth=6, min_samples_leaf=40, class_weight="balanced", random_state=SEED)
    rf = RandomForestClassifier(n_estimators=200, max_depth=12, min_samples_leaf=10, class_weight="balanced",
                                n_jobs=-1, random_state=SEED)
    xgb_args = dict(n_estimators=800, max_depth=4, learning_rate=0.03, subsample=0.85, colsample_bytree=0.8,
                    eval_metric="logloss", random_state=SEED, n_jobs=-1)
    xgb = XGBClassifier(scale_pos_weight=pos_weight, **xgb_args)
    smote = lambda est: ImbPipeline([("scale", StandardScaler()), ("smote", SMOTE(random_state=SEED)), ("model", est)])
    plain = lambda est: Pipeline([("scale", StandardScaler()), ("model", est)])
    return {
        "Logistic Regression": plain(LogisticRegression(max_iter=2000)),
        "Logistic Regression (class weights)": plain(lr),
        "Logistic Regression (SMOTE)": smote(LogisticRegression(max_iter=2000)),
        "Decision Tree": plain(DecisionTreeClassifier(max_depth=6, min_samples_leaf=40, random_state=SEED)),
        "Decision Tree (class weights)": plain(dt),
        "Decision Tree (SMOTE)": smote(DecisionTreeClassifier(max_depth=6, min_samples_leaf=40, random_state=SEED)),
        "Random Forest": plain(RandomForestClassifier(n_estimators=200, max_depth=12, min_samples_leaf=10,
                                                      n_jobs=-1, random_state=SEED)),
        "Random Forest (class weights)": plain(rf),
        "Random Forest (SMOTE)": smote(RandomForestClassifier(n_estimators=200, max_depth=12, min_samples_leaf=10,
                                                              n_jobs=-1, random_state=SEED)),
        "XGBoost": plain(XGBClassifier(**xgb_args)),
        "XGBoost (class weights)": plain(xgb),
        "XGBoost (SMOTE)": smote(XGBClassifier(**xgb_args)),
    }


def main(src, out):
    X, m = load(src)
    tr = m["presentation"] != TEST_PRESENTATION
    Xtr, ytr, Xte, yte = X[tr], m.loc[tr, "y"], X[~tr], m.loc[~tr, "y"]
    pos_weight = float((ytr == 0).sum() / (ytr == 1).sum())
    print(f"train {len(Xtr)} (at risk {ytr.mean():.1%}), test {len(Xte)} (at risk {yte.mean():.1%})")

    # The same student appears at weeks 5, 9 and 13, so folds are grouped by student
    # and course. Otherwise the model would be tested on students it had already seen.
    groups = (m.loc[tr, "module"] + m.loc[tr, "presentation"] + m.loc[tr, "id_student"].astype(str)).values
    cv = StratifiedGroupKFold(n_splits=5, shuffle=True, random_state=SEED)
    scoring = ["roc_auc", "f1", "precision", "recall", "accuracy"]
    results = {}
    for name, pipe in candidates(pos_weight).items():
        s = cross_validate(pipe, Xtr, ytr, cv=cv, groups=groups, scoring=scoring, n_jobs=1)
        results[name] = {k: round(float(np.mean(s[f"test_{k}"])), 4) for k in scoring}
        print(f"{name:40s} " + "  ".join(f"{k}={v:.3f}" for k, v in results[name].items()))

    best_acc = max(r["accuracy"] for r in results.values())
    shortlist = {n: r for n, r in results.items() if r["accuracy"] >= best_acc - 0.001}
    chosen = max(shortlist, key=lambda n: (shortlist[n]["recall"], shortlist[n]["accuracy"]))
    print("chosen:", chosen)

    # Cross-validated accuracy of the chosen model at each week of the semester.
    cvp = cross_val_predict(candidates(pos_weight)[chosen], Xtr, ytr, cv=cv, groups=groups, method="predict_proba")[:, 1]
    wk = m.loc[tr, "week"].values
    cv_by_week = {int(w): {"accuracy": round(float(accuracy_score(ytr[wk == w], cvp[wk == w] >= 0.5)), 4),
                           "roc_auc": round(float(roc_auc_score(ytr[wk == w], cvp[wk == w])), 4),
                           "recall": round(float(recall_score(ytr[wk == w], cvp[wk == w] >= 0.5)), 4)}
                  for w in sorted(set(wk))}
    print("cv by week:", cv_by_week)

    final = candidates(pos_weight)[chosen].fit(Xtr, ytr)
    p = final.predict_proba(Xte)[:, 1]
    pred = (p >= 0.5).astype(int)
    test = {
        "roc_auc": round(float(roc_auc_score(yte, p)), 4),
        "f1": round(float(f1_score(yte, pred)), 4),
        "precision": round(float(precision_score(yte, pred)), 4),
        "recall": round(float(recall_score(yte, pred)), 4),
        "accuracy": round(float(accuracy_score(yte, pred)), 4),
        "confusion_matrix": confusion_matrix(yte, pred).tolist(),
    }
    test["by_week"] = {}
    for w in sorted(m.loc[~tr, "week"].unique()):
        mask = (m.loc[~tr, "week"] == w).values
        test["by_week"][int(w)] = {"roc_auc": round(float(roc_auc_score(yte[mask], p[mask])), 4),
                                   "accuracy": round(float(accuracy_score(yte[mask], pred[mask])), 4),
                                   "recall": round(float(recall_score(yte[mask], pred[mask])), 4)}
    print("test (2014J):", test)

    # Risk bands. High starts at 0.75, the alert threshold in the original design.
    bands = {"low_below": 0.40, "high_from": 0.75}
    band = np.where(p >= bands["high_from"], "high", np.where(p >= bands["low_below"], "medium", "low"))
    band_rates = {b: {"students": int((band == b).sum()), "actual_at_risk_rate": round(float(yte[band == b].mean()), 4)}
                  for b in ["low", "medium", "high"]}
    print("bands:", band_rates)

    est = final.named_steps["model"]
    if hasattr(est, "feature_importances_"):
        imp = est.feature_importances_
    else:
        imp = np.abs(est.coef_[0])
    importance = sorted(({"feature": f, "label": LABELS[f], "importance": round(float(v), 4)}
                         for f, v in zip(FEATURES, imp / imp.sum())), key=lambda d: -d["importance"])

    # Background sample for SHAP, kept small so explanations stay fast.
    background = Xtr.sample(200, random_state=SEED)

    joblib.dump({"pipeline": final, "features": FEATURES, "background": background}, f"{out}/model.joblib")
    card = {
        "model": chosen, "trained_at": datetime.now(timezone.utc).isoformat(timespec="seconds"),
        "dataset": "Open University Learning Analytics Dataset (OULAD) on a 15-week timeline, snapshots at the end of weeks 3, 5, 7, 9, 11 and 13",
        "target": "at risk = final result Fail or Withdrawn",
        "train_presentations": sorted(m.loc[tr, "presentation"].unique().tolist()),
        "test_presentation": TEST_PRESENTATION, "train_size": int(len(Xtr)), "test_size": int(len(Xte)),
        "cross_validation": results, "cross_validation_by_week": cv_by_week, "test": test, "risk_bands": bands, "band_check_on_test": band_rates,
        "feature_importance": importance, "features": FEATURES,
    }
    with open(f"{out}/model_card.json", "w") as f:
        json.dump(card, f, indent=2)

    # Charts for Chapter 6, plain black and grey.
    plt.rcParams.update({"font.family": "serif", "font.size": 10})
    cm = np.array(test["confusion_matrix"])
    fig, ax = plt.subplots(figsize=(4.2, 3.6), dpi=200)
    ax.imshow(cm, cmap="Greys")
    for (i, j), v in np.ndenumerate(cm):
        ax.text(j, i, f"{v:,}", ha="center", va="center", color="white" if v > cm.max() / 2 else "black")
    ax.set_xticks([0, 1], ["Not at risk", "At risk"]); ax.set_yticks([0, 1], ["Not at risk", "At risk"])
    ax.set_xlabel("Predicted"); ax.set_ylabel("Actual"); ax.set_title(f"Confusion matrix, {TEST_PRESENTATION} test set")
    fig.tight_layout(); fig.savefig(f"{out}/confusion_matrix.png"); plt.close(fig)

    fpr, tpr, _ = roc_curve(yte, p)
    fig, ax = plt.subplots(figsize=(4.2, 3.6), dpi=200)
    ax.plot(fpr, tpr, color="black", label=f"{chosen.split(' (')[0]} (AUC = {test['roc_auc']:.3f})")
    ax.plot([0, 1], [0, 1], color="grey", linestyle="--", linewidth=0.8)
    ax.set_xlabel("False positive rate"); ax.set_ylabel("True positive rate"); ax.set_title("ROC curve")
    ax.legend(loc="lower right", frameon=False)
    fig.tight_layout(); fig.savefig(f"{out}/roc_curve.png"); plt.close(fig)

    fig, ax = plt.subplots(figsize=(5.2, 3.6), dpi=200)
    lab = [d["label"] for d in importance][::-1]; val = [d["importance"] for d in importance][::-1]
    ax.barh(lab, val, color="#555555")
    ax.set_xlabel("Relative importance"); ax.set_title("Feature importance")
    for s in ["top", "right"]:
        ax.spines[s].set_visible(False)
    fig.tight_layout(); fig.savefig(f"{out}/feature_importance.png"); plt.close(fig)
    fig, ax = plt.subplots(figsize=(5.2, 3.4), dpi=200)
    weeks = sorted(test["by_week"])
    ax.plot(weeks, [cv_by_week[w]["accuracy"] * 100 for w in weeks], color="#888888", marker="s", label="Cross-validation (2013B to 2014B)")
    ax.plot(weeks, [test["by_week"][w]["accuracy"] * 100 for w in weeks], color="black", marker="o", label=f"Test semester ({TEST_PRESENTATION})")
    ax.axhline(85, color="black", linestyle="--", linewidth=0.8)
    ax.text(weeks[0], 85.6, "Target, 85%", fontsize=8)
    ax.set_xticks(weeks); ax.set_xlabel("Week of the semester"); ax.set_ylabel("Accuracy (%)")
    ax.set_title("Accuracy by week of the semester")
    ax.legend(loc="lower right", frameon=False, fontsize=8)
    for s in ["top", "right"]:
        ax.spines[s].set_visible(False)
    fig.tight_layout(); fig.savefig(f"{out}/accuracy_by_week.png"); plt.close(fig)
    print("saved model, card and charts to", out)


if __name__ == "__main__":
    main(sys.argv[1], sys.argv[2])

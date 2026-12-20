"""Prediction service called by the Laravel application.

Run:   python service/app.py            (listens on http://127.0.0.1:5001)
Env:   SPRS_API_KEY   shared secret; every request must send it in the X-API-Key header.
                      If not set, it is read from web/.env, so it only has to be set once.
       SPRS_MODEL     path to model.joblib (default: ../artifacts/model.joblib)
       SPRS_PORT      port (default 5001)

Endpoints
  GET  /health    service status and model name
  GET  /model     model card (metrics, features, risk bands)
  POST /predict   {"records": [ {"ref": "...", <raw record>} , ... ], "context": {...optional}}
                  All records in one call must belong to the same course, because the
                  "compared with classmates" features are worked out from the batch.
"""
from __future__ import annotations

import json
import os
import sys
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
import shap
from flask import Flask, jsonify, request

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE.parent))
from features import FEATURES, LABELS, add_class_context, build_features, to_row  # noqa: E402

MODEL_PATH = Path(os.environ.get("SPRS_MODEL", HERE.parent / "artifacts" / "model.joblib"))
CARD_PATH = MODEL_PATH.with_name("model_card.json")


def _key_from_web_env() -> str:
    """Use the same SPRS_API_KEY as the Laravel app when it is not set in the environment."""
    env = HERE.parent.parent / "web" / ".env"
    if env.is_file():
        for line in env.read_text(encoding="utf-8").splitlines():
            if line.strip().startswith("SPRS_API_KEY="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    return ""


API_KEY = os.environ.get("SPRS_API_KEY") or _key_from_web_env()

# Features that describe the situation but are not something a student or advisor can act on.
NOT_SHOWN = {"current_week"}

bundle = joblib.load(MODEL_PATH)
pipeline = bundle["pipeline"]
if bundle.get("xgb_json"):
    # portable copy (used by the Windows package): the XGBoost model is kept in its own JSON file
    pipeline.named_steps["model"].load_model(MODEL_PATH.parent / bundle["xgb_json"])
card = json.loads(CARD_PATH.read_text())
BANDS = card["risk_bands"]
scaler = pipeline.named_steps["scale"]
model = pipeline.named_steps["model"]
explainer = shap.TreeExplainer(model) if hasattr(model, "feature_importances_") else \
    shap.LinearExplainer(model, scaler.transform(bundle["background"]))

app = Flask(__name__)


def risk_level(p: float) -> str:
    if p >= BANDS["high_from"]:
        return "high"
    return "medium" if p >= BANDS["low_below"] else "low"


def plural(n: float, word: str) -> str:
    n = int(round(n))
    return f"{n} {word}" + ("" if n == 1 else "s")


def describe(name: str, v: float, ctx: dict, f: dict | None = None) -> str:
    """One short, plain sentence per factor, as shown on the dashboards."""
    if name == "attendance_rate":
        return f"Attendance is {v:.0%}"
    if name == "avg_weekly_clicks":
        return f"LMS activity averages {v:.0f} clicks a week"
    if name == "engagement_trend":
        if v < 1:
            return f"LMS activity has dropped by about {1 - v:.0%} in the last three weeks"
        return f"LMS activity has risen by about {v - 1:.0%} in the last three weeks"
    if name == "inactive_recent_weeks":
        return "Active on the LMS this week" if v == 0 else f"No LMS activity in the last {plural(v, 'week')}"
    if name == "avg_score":
        return "No assessment marks yet" if v == 0 else f"Assessment average is {v:.0f}%"
    if name == "submission_rate":
        return f"{v:.0%} of assessments due so far have been submitted"
    if name == "late_submissions":
        return "No late submissions" if v == 0 else f"{plural(v, 'late submission')}"
    if name == "missed_assessments":
        return "No missed assessments" if v == 0 else f"{plural(v, 'assessment')} missed"
    if name == "prev_attempts":
        return "First attempt at this course" if v == 0 else f"{plural(v, 'previous attempt')} at this course"
    if name == "credits":
        return f"Study load of {v:.0f} credits this semester"
    if name == "marks_earned":
        return "No marks earned yet" if v == 0 else f"Has earned {v:.0f}% of the marks available so far"
    if name == "active_weeks_share":
        return f"Active on the LMS in {v:.0%} of weeks so far"
    if name == "recent_clicks":
        return f"LMS activity averages {v:.0f} clicks a week over the last two weeks"
    if name == "recent_attendance":
        return f"Attendance over the last two weeks is {v:.0%}"
    if name == "recent_clicks_vs_class":
        return f"Recent LMS activity is {v:.0%} of the class median"
    if name == "clicks_vs_class":
        return f"LMS activity is {v:.0%} of the class median"
    if name == "score_vs_class":
        if f is not None and f.get("avg_score", 0) == 0:
            return f"No assessment marks yet, while the class average is {ctx['mean_score']:.0f}%"
        if abs(v) < 1:
            return "Assessment average is in line with the class"
        return f"Assessment average is {abs(v):.0f} points {'below' if v < 0 else 'above'} the class average"
    if name == "attendance_vs_class":
        if abs(v) < 0.01:
            return "Attendance is in line with the class"
        return f"Attendance is {abs(v) * 100:.0f} points {'below' if v < 0 else 'above'} the class average"
    return f"{LABELS.get(name, name)}: {v}"


@app.before_request
def check_key():
    if API_KEY and request.path != "/health" and request.headers.get("X-API-Key") != API_KEY:
        return jsonify({"error": "invalid or missing API key"}), 401
    return None


@app.get("/health")
def health():
    return jsonify({"status": "ok", "model": card["model"], "trained_at": card["trained_at"]})


@app.get("/model")
def model_info():
    return jsonify(card)


@app.post("/predict")
def predict():
    body = request.get_json(silent=True) or {}
    recs = body.get("records")
    if not isinstance(recs, list) or not recs:
        return jsonify({"error": "send a non-empty 'records' list"}), 422
    if len(recs) > 5000:
        return jsonify({"error": "at most 5000 records per call"}), 422

    feats = [build_features(r) for r in recs]
    ctx = add_class_context(feats, body.get("context"))
    X = pd.DataFrame([to_row(f) for f in feats], columns=FEATURES)
    probs = pipeline.predict_proba(X)[:, 1]
    sv = explainer.shap_values(scaler.transform(X))
    sv = np.asarray(sv[1] if isinstance(sv, list) else sv)

    out = []
    for i, r in enumerate(recs):
        contrib = [(FEATURES[j], float(sv[i, j])) for j in range(len(FEATURES)) if FEATURES[j] not in NOT_SHOWN]
        contrib.sort(key=lambda t: -abs(t[1]))
        factors = [{
            "feature": name, "label": LABELS[name], "value": feats[i][name],
            "impact": round(val, 4), "direction": "raises risk" if val > 0 else "lowers risk",
            "text": describe(name, feats[i][name], ctx, feats[i]),
        } for name, val in contrib[:6]]
        p = float(probs[i])
        out.append({
            "ref": r.get("ref"), "probability": round(p, 4), "risk_level": risk_level(p),
            "features": feats[i], "factors": factors,
        })
    return jsonify({"model": card["model"], "class_context": ctx, "results": out})


if __name__ == "__main__":
    app.run(host=os.environ.get("SPRS_HOST", "127.0.0.1"), port=int(os.environ.get("SPRS_PORT", "5001")))

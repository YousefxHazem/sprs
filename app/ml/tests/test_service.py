"""Tests for the feature builder and the prediction API.  Run:  python -m pytest ml/tests"""
import os
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))
sys.path.insert(0, str(ROOT / "service"))
os.environ["SPRS_API_KEY"] = "test-key"

from features import FEATURES, add_class_context, build_features  # noqa: E402
import app as service  # noqa: E402

service.API_KEY = "test-key"
client = service.app.test_client()
H = {"X-API-Key": "test-key"}

ENGAGED = {"ref": "good", "current_week": 9, "weekly_clicks": [150] * 9, "weekly_attendance": [1] * 9,
           "assessments": [{"due_week": 3, "submitted_week": 3, "score": 82, "weight": 10},
                           {"due_week": 7, "submitted_week": 7, "score": 78, "weight": 20}],
           "prev_attempts": 0, "credits": 60}
STRUGGLING = {"ref": "weak", "current_week": 9, "weekly_clicks": [60, 30, 10, 0, 0, 0, 0, 0, 0],
              "weekly_attendance": [1, 0.5, 0.5, 0, 0, 0, 0, 0, 0],
              "assessments": [{"due_week": 3, "submitted_week": 5, "score": 41, "weight": 10},
                              {"due_week": 7, "submitted_week": None, "score": None, "weight": 20}],
              "prev_attempts": 1, "credits": 120}


def test_features_basic():
    f = build_features(STRUGGLING)
    assert f["inactive_recent_weeks"] == 6
    assert f["late_submissions"] == 1 and f["missed_assessments"] == 1
    assert f["submission_rate"] == 0.5
    assert abs(f["attendance_rate"] - 2 / 9) < 1e-3


def test_future_assessments_ignored():
    rec = dict(ENGAGED, current_week=5)
    f = build_features(rec)
    assert f["submission_rate"] == 1.0 and f["avg_score"] == 82


def test_class_context_added():
    feats = [build_features(ENGAGED), build_features(STRUGGLING)]
    ctx = add_class_context(feats)
    assert set(FEATURES) <= set(feats[0])
    assert feats[0]["score_vs_class"] > 0 > feats[1]["score_vs_class"]
    assert ctx["median_weekly_clicks"] > 0


def test_health_needs_no_key():
    assert client.get("/health").status_code == 200


def test_predict_requires_key():
    assert client.post("/predict", json={"records": [ENGAGED]}).status_code == 401


def test_predict_rejects_empty():
    assert client.post("/predict", json={"records": []}, headers=H).status_code == 422


def test_predict_orders_risk_sensibly():
    r = client.post("/predict", json={"records": [ENGAGED, STRUGGLING]}, headers=H)
    assert r.status_code == 200
    res = {x["ref"]: x for x in r.get_json()["results"]}
    assert res["weak"]["probability"] > res["good"]["probability"]
    assert res["weak"]["risk_level"] in {"medium", "high"}
    assert res["good"]["risk_level"] == "low"
    assert res["weak"]["factors"] and all(f["text"] for f in res["weak"]["factors"])
    assert all(f["feature"] != "current_week" for f in res["weak"]["factors"])

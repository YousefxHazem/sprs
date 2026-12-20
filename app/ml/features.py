"""Feature engineering shared by model training and the prediction service.

Both sides describe one student in one course with the same "raw record":

    {
        "current_week": 9,
        "weekly_clicks": [120, 95, 0, ...],        # LMS clicks per week, weeks 1..current_week
        "weekly_attendance": [1.0, 0.5, 0.0, ...],  # share of sessions attended per week (0..1)
        "assessments": [                           # assessments due up to current_week
            {"due_week": 3, "submitted_week": 3, "score": 72, "weight": 10},
            {"due_week": 8, "submitted_week": None, "score": None, "weight": 20},
        ],
        "prev_attempts": 0,
        "credits": 60,
    }

Keeping one function for both training and live predictions means the web
application and the model can never disagree about how a feature is built.
Demographic fields (gender, age, region, disability, deprivation band) are
deliberately not used, so the model cannot judge students by who they are.
"""
from __future__ import annotations

import math
from typing import Any

FEATURES = [
    "attendance_rate",
    "avg_weekly_clicks",
    "engagement_trend",
    "inactive_recent_weeks",
    "avg_score",
    "submission_rate",
    "late_submissions",
    "missed_assessments",
    "prev_attempts",
    "credits",
    "current_week",
    "marks_earned",
    "active_weeks_share",
    "recent_clicks",
    "recent_attendance",
    "clicks_vs_class",
    "score_vs_class",
    "attendance_vs_class",
    "recent_clicks_vs_class",
]

# Plain-language labels used in explanations shown to students and staff.
LABELS = {
    "attendance_rate": "Attendance",
    "avg_weekly_clicks": "LMS activity",
    "engagement_trend": "Recent change in LMS activity",
    "inactive_recent_weeks": "Recent inactive weeks",
    "avg_score": "Assessment average",
    "submission_rate": "Assessments submitted",
    "late_submissions": "Late submissions",
    "missed_assessments": "Missed assessments",
    "prev_attempts": "Previous attempts at this course",
    "credits": "Study load (credits)",
    "current_week": "Week of the semester",
    "marks_earned": "Marks earned so far",
    "active_weeks_share": "Weeks with LMS activity",
    "recent_clicks": "LMS activity in the last two weeks",
    "recent_attendance": "Attendance in the last two weeks",
    "clicks_vs_class": "LMS activity compared with classmates",
    "score_vs_class": "Assessment average compared with classmates",
    "attendance_vs_class": "Attendance compared with classmates",
    "recent_clicks_vs_class": "Recent LMS activity compared with classmates",
}


def _num(x: Any, default: float = 0.0) -> float:
    try:
        v = float(x)
        return default if math.isnan(v) else v
    except (TypeError, ValueError):
        return default


def build_features(rec: dict) -> dict:
    """Turn one raw record into the model's feature dictionary."""
    week = max(1, int(_num(rec.get("current_week"), 1)))
    clicks = [_num(c) for c in (rec.get("weekly_clicks") or [])][:week]
    clicks += [0.0] * (week - len(clicks))
    att = [min(1.0, max(0.0, _num(a))) for a in (rec.get("weekly_attendance") or [])][:week]
    att += [0.0] * (week - len(att))

    recent = clicks[-3:]
    earlier = clicks[:-3] or clicks
    trend = (sum(recent) / len(recent) + 1.0) / (sum(earlier) / len(earlier) + 1.0)

    inactive = 0
    for c in reversed(clicks):
        if c > 0:
            break
        inactive += 1

    due = [a for a in (rec.get("assessments") or []) if _num(a.get("due_week"), 99) <= week]
    submitted = [a for a in due if a.get("submitted_week") is not None and a.get("score") is not None]
    late = [a for a in submitted if _num(a["submitted_week"]) > _num(a["due_week"])]
    scores = [_num(a["score"]) for a in submitted]
    weight_due = sum(_num(a.get("weight"), 1) for a in due)
    earned = sum(_num(a["score"]) * _num(a.get("weight"), 1) for a in submitted)

    return {
        "attendance_rate": round(sum(att) / week, 4),
        "avg_weekly_clicks": round(sum(clicks) / week, 2),
        "engagement_trend": round(min(trend, 10.0), 4),
        "inactive_recent_weeks": float(inactive),
        # A student with nothing submitted gets 0, which is what an advisor would see too.
        "avg_score": round(sum(scores) / len(scores), 2) if scores else 0.0,
        "submission_rate": round(len(submitted) / len(due), 4) if due else 1.0,
        "late_submissions": float(len(late)),
        "missed_assessments": float(len(due) - len(submitted)),
        "prev_attempts": _num(rec.get("prev_attempts")),
        "credits": _num(rec.get("credits"), 60),
        "current_week": float(week),
        # Weighted marks gained so far out of the marks available so far (missed work counts as 0).
        "marks_earned": round(earned / weight_due, 2) if weight_due > 0 else 0.0,
        "active_weeks_share": round(sum(1 for c in clicks if c > 0) / week, 4),
        "recent_clicks": round(sum(clicks[-2:]) / len(clicks[-2:]), 2),
        "recent_attendance": round(sum(att[-2:]) / len(att[-2:]), 4),
    }


def _median(v):
    v = sorted(v)
    if not v:
        return 0.0
    mid = len(v) // 2
    return v[mid] if len(v) % 2 else (v[mid - 1] + v[mid]) / 2


def add_class_context(feats: list[dict], context: dict | None = None) -> dict:
    """Add the four "compared with classmates" features to a batch from ONE course.

    The class figures come from the batch itself, or from `context` when given
    (useful when predicting a single student). Returns the context used.
    """
    if context is None:
        scored = [f["avg_score"] for f in feats if f["submission_rate"] > 0 and f["avg_score"] > 0]
        context = {
            "median_weekly_clicks": _median([f["avg_weekly_clicks"] for f in feats]),
            "mean_score": sum(scored) / len(scored) if scored else 0.0,
            "mean_attendance": sum(f["attendance_rate"] for f in feats) / len(feats) if feats else 0.0,
            "median_recent_clicks": _median([f["recent_clicks"] for f in feats]),
        }
    for f in feats:
        f["clicks_vs_class"] = round(f["avg_weekly_clicks"] / (context["median_weekly_clicks"] + 1.0), 4)
        f["score_vs_class"] = round(f["avg_score"] - context["mean_score"], 2)
        f["attendance_vs_class"] = round(f["attendance_rate"] - context["mean_attendance"], 4)
        f["recent_clicks_vs_class"] = round(f["recent_clicks"] / (context.get("median_recent_clicks", 0.0) + 1.0), 4)
    return context


def to_row(feat: dict) -> list[float]:
    return [float(feat[f]) for f in FEATURES]

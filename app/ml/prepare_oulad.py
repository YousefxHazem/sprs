"""Convert the Open University Learning Analytics Dataset (OULAD) into raw records.

Usage:  python prepare_oulad.py <path-to-oulad-folder> <output.jsonl>

Each output line is one student in one course presentation, observed at the end
of a given semester week (3, 5, 7, 9, 11 or 13), with the label we want to predict:
at_risk = 1 when the final result was Fail or Withdrawn.

OULAD courses last about 34 to 38 weeks, while a semester at the university has
15 teaching weeks. Each OULAD presentation is therefore placed on a 15-week
timeline: semester week s covers days (s-1)*L/15 to s*L/15, where L is the length
of that presentation in days. Week 9 then means 60% of the course has passed,
both in OULAD and on campus, so the evidence the model learns from matches what
an advisor has at the same point of a real semester.

Taking snapshots at several weeks lets one model work all through the semester:
it learns that week 3 evidence is thinner than week 13 evidence.

Students who had already withdrawn by the snapshot week are left out of that
snapshot, because by then the question is no longer an early warning.

How OULAD maps onto the platform's data:
  * LMS clicks per week   -> sum of VLE clicks in that semester week
  * attendance per week   -> active study days that week / expected sessions (2 per calendar
                             week, so about 5 per semester week), capped at 1.
                             OULAD is a distance-learning dataset with no class register,
                             so regular weekly activity stands in for attendance.
  * assessments           -> TMA and CMA assessments due by the snapshot week, with
                             submission week and score (a submission made after the
                             snapshot counts as not yet submitted)
"""
import json
import sys

import pandas as pd

CUTOFF_WEEKS = [3, 5, 7, 9, 11, 13]
SEMESTER_WEEKS = 15
SESSIONS_PER_CALENDAR_WEEK = 2


def main(src: str, out: str) -> None:
    key = ["code_module", "code_presentation", "id_student"]
    info = pd.read_csv(f"{src}/studentInfo.csv").merge(
        pd.read_csv(f"{src}/studentRegistration.csv", na_values="?"), on=key, how="left")
    length = pd.read_csv(f"{src}/courses.csv").set_index(["code_module", "code_presentation"])[
        "module_presentation_length"].to_dict()
    span = {k: L / SEMESTER_WEEKS for k, L in length.items()}          # days per semester week

    def week_of(course, day: float) -> int:
        return min(SEMESTER_WEEKS, max(1, int(day // span[course]) + 1))

    ass = pd.read_csv(f"{src}/assessments.csv", na_values="?")
    ass = ass[ass["assessment_type"] != "Exam"].dropna(subset=["date"])
    sa = pd.read_csv(f"{src}/studentAssessment.csv", na_values="?")

    parts = []
    for ch in pd.read_csv(f"{src}/studentVle.csv", usecols=key + ["date", "sum_click"], chunksize=2_000_000):
        parts.append(ch[ch["date"] >= 0])
    vle = pd.concat(parts)
    sp = vle.set_index(["code_module", "code_presentation"]).index.map(span)
    vle["week"] = (vle["date"] // sp.values + 1).clip(upper=SEMESTER_WEEKS).astype(int)
    clicks = vle.groupby(key + ["week"])["sum_click"].sum().to_dict()
    days = vle.groupby(key + ["week"])["date"].nunique().to_dict()

    sub = {(r.id_student, r.id_assessment): r for r in sa.itertuples()}
    course_ass = {k: list(g.itertuples()) for k, g in ass.groupby(["code_module", "code_presentation"])}

    n = 0
    with open(out, "w") as f:
        for week in CUTOFF_WEEKS:
            for course, grp in info.groupby(["code_module", "code_presentation"]):
                cutoff_day = week * span[course]
                expected = SESSIONS_PER_CALENDAR_WEEK * span[course] / 7
                active = grp[~(grp["date_unregistration"].notna() & (grp["date_unregistration"] < cutoff_day))]
                for r in active.itertuples():
                    k = (r.code_module, r.code_presentation, r.id_student)
                    wc = [float(clicks.get(k + (w,), 0)) for w in range(1, week + 1)]
                    wa = [round(min(1.0, days.get(k + (w,), 0) / expected), 4) for w in range(1, week + 1)]
                    items = []
                    for a in course_ass.get(course, []):
                        if a.date >= cutoff_day:
                            continue
                        s = sub.get((r.id_student, a.id_assessment))
                        known = s is not None and pd.notna(s.score) and (s.is_banked == 1 or s.date_submitted < cutoff_day)
                        due = week_of(course, a.date)
                        if known:
                            sw = due if s.is_banked == 1 else week_of(course, max(s.date_submitted, 0))
                            items.append({"due_week": due, "submitted_week": sw,
                                          "score": float(s.score), "weight": float(a.weight)})
                        else:
                            items.append({"due_week": due, "submitted_week": None,
                                          "score": None, "weight": float(a.weight)})
                    f.write(json.dumps({
                        "module": r.code_module, "presentation": r.code_presentation, "id_student": int(r.id_student),
                        "final_result": r.final_result, "at_risk": int(r.final_result in ("Fail", "Withdrawn")),
                        "current_week": week, "weekly_clicks": wc, "weekly_attendance": wa, "assessments": items,
                        "prev_attempts": int(r.num_of_prev_attempts), "credits": int(r.studied_credits),
                    }) + "\n")
                    n += 1
    print(f"wrote {n} records to {out}")


if __name__ == "__main__":
    main(sys.argv[1], sys.argv[2])

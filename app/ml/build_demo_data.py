"""Build the demo data for the web platform from OULAD presentation 2014J.

Usage:  python build_demo_data.py <oulad-folder> <records.jsonl> <web-folder> <import-samples-folder>

2014J is the test semester, so the model never saw these students during training.
Like the training data, each presentation is placed on a 15-week timeline (see prepare_oulad.py).
Five OULAD modules are renamed as Computer Science courses, a sample of real
student records is taken from each, and every record gets a made-up name.

Outputs
  web/database/data/demo.json        read by DemoSeeder (semester at the end of week 9)
  import-samples/activity-weeks-10-13.csv
  import-samples/results-weeks-10-13.csv
      Real later-week data for the same students, so the CSV import and the
      "new week" flow can be shown in the demo.
"""
import csv
import json
import random
import sys
from pathlib import Path

import pandas as pd

random.seed(7)
COURSES = {
    "AAA": ("CSC 201", "Object-Oriented Programming"),
    "BBB": ("CSC 213", "Data Structures"),
    "CCC": ("CSC 301", "Database Systems"),
    "DDD": ("CSC 315", "Computer Networks"),
    "FFF": ("CSC 340", "Software Engineering"),
}
PER_COURSE = 34
DEMO_WEEK = 9
LAST_WEEK = 13
SESSIONS = 2

FIRST_F = ["Fatema", "Maryam", "Zainab", "Noora", "Sara", "Aisha", "Latifa", "Hessa", "Reem", "Dana", "Layla",
           "Amna", "Shaikha", "Mariam", "Hala", "Lulwa", "Rawan", "Yasmeen", "Jood", "Nada", "Ghada", "Asma"]
FIRST_M = ["Ahmed", "Mohammed", "Ali", "Hasan", "Yousif", "Abdulla", "Khalid", "Salman", "Faisal", "Hamad", "Omar",
           "Jassim", "Isa", "Rashid", "Mahmood", "Sayed Ali", "Hussain", "Nasser", "Fahad", "Majed", "Talal", "Ebrahim"]
LAST = ["Al Khalifa", "Al Mahmood", "Al Sayed", "Al Hashimi", "Al Doseri", "Al Kooheji", "Al Zayani", "Al Mannai",
        "Al Ansari", "Al Jishi", "Al Noaimi", "Al Rumaihi", "Al Mutawa", "Al Sitri", "Al Qassab", "Al Arrayed",
        "Al Baharna", "Al Shehabi", "Al Musallam", "Al Fardan", "Al Moosawi", "Al Binali", "Al Majed", "Al Awadhi"]
PROGRAMS = ["BSc Computer Science", "BSc Computer Science", "BSc Computer Science", "BSc Management Information Systems"]


def main(oulad, records, web, samples):
    ass = pd.read_csv(f"{oulad}/assessments.csv", na_values="?")
    ass = ass[(ass.code_presentation == "2014J") & (ass.assessment_type != "Exam") & ass.code_module.isin(COURSES)]
    ass = ass.dropna(subset=["date"])
    length = pd.read_csv(f"{oulad}/courses.csv").set_index(["code_module", "code_presentation"])[
        "module_presentation_length"].to_dict()
    span = {m: length[(m, "2014J")] / 15 for m in COURSES}
    ass = ass[ass.date < ass.code_module.map(span) * LAST_WEEK].sort_values(["code_module", "date"])

    recs = {9: {}, 13: {}}
    with open(records) as f:
        for line in f:
            r = json.loads(line)
            if r["presentation"] == "2014J" and r["module"] in COURSES and r["current_week"] in recs:
                recs[r["current_week"]][(r["module"], r["id_student"])] = r

    courses, assessments, enrollments = [], [], []
    activity_rows, result_rows = [], []
    picked = {}
    for mod in COURSES:
        keys = sorted(k for k in recs[9] if k[0] == mod)
        picked[mod] = random.sample(keys, PER_COURSE)

    n_students = 120
    students = []
    used = set()
    for i in range(n_students):
        female = i % 2 == 0
        while True:
            first = random.choice(FIRST_F if female else FIRST_M)
            name = f"{first} {random.choice(LAST)}"
            if name not in used:
                used.add(name)
                break
        students.append({"code": f"2023{random.randint(1000000, 9999999)}", "name": name,
                         "program": random.choice(PROGRAMS), "year": random.choice([2, 3, 3, 4]),
                         "cumulative_gpa": None, "advisor": 1 if i < n_students // 2 else 2})

    slot = 0
    for ci, (mod, (code, title)) in enumerate(COURSES.items()):
        a_mod = ass[ass.code_module == mod]
        n_tma = n_cma = 0
        a_list = []
        for a in a_mod.itertuples():
            if a.assessment_type == "TMA":
                n_tma += 1; t = f"Assignment {n_tma}"; typ = "assignment"
            else:
                n_cma += 1; t = f"Quiz {n_cma}"; typ = "quiz"
            a_list.append({"key": int(a.id_assessment), "title": t, "type": typ,
                           "due_week": int(min(15, a.date // span[mod] + 1)), "weight": float(a.weight)})
        courses.append({"code": code, "title": title, "credits": 3, "instructor": [1, 2, 3, 4, 4][ci],
                        "current_week": DEMO_WEEK, "total_weeks": 15, "semester": "First 2026/2027",
                        "source_module": mod, "assessments": a_list})
        for k in picked[mod]:
            r9, r13 = recs[9][k], recs[13].get(k)
            stu = slot % n_students
            slot += 7  # spreads courses over students so many take two courses
            att = [round(x * SESSIONS) for x in r9["weekly_attendance"]]
            enr = {"course": code, "student": stu, "prev_attempts": r9["prev_attempts"],
                   "weekly": [{"week": w + 1, "lms_clicks": int(r9["weekly_clicks"][w]),
                               "sessions_attended": att[w], "sessions_held": SESSIONS} for w in range(DEMO_WEEK)],
                   "results": []}
            # Results known by week 9, matched to assessments by due week order.
            due9 = [a for a in a_list if a["due_week"] <= DEMO_WEEK]
            for a, item in zip(due9, sorted(r9["assessments"], key=lambda x: x["due_week"])):
                if item["submitted_week"] is not None:
                    enr["results"].append({"assessment": a["title"], "submitted_week": item["submitted_week"],
                                           "score": item["score"]})
            enrollments.append(enr)
            sc = students[stu]["code"]
            if r13:
                for w in range(DEMO_WEEK, LAST_WEEK):
                    activity_rows.append([sc, code, w + 1, int(r13["weekly_clicks"][w]),
                                          round(r13["weekly_attendance"][w] * SESSIONS), SESSIONS])
                done9 = {x["assessment"] for x in enr["results"]}
                due13 = [a for a in a_list if a["due_week"] <= LAST_WEEK]
                for a, item in zip(due13, sorted(r13["assessments"], key=lambda x: x["due_week"])):
                    if a["title"] not in done9 and item["submitted_week"] is not None:
                        result_rows.append([sc, code, a["title"], item["submitted_week"], item["score"]])
            else:  # withdrew between week 9 and 13: no more activity
                for w in range(DEMO_WEEK, LAST_WEEK):
                    activity_rows.append([sc, code, w + 1, 0, 0, SESSIONS])

    # GPA loosely tied to how the student is doing, so the profile looks coherent.
    for i, s in enumerate(students):
        mine = [e for e in enrollments if e["student"] == i]
        scores = [r["score"] for e in mine for r in e["results"]]
        base = (sum(scores) / len(scores)) if scores else 55
        s["cumulative_gpa"] = round(min(4.0, max(1.2, 1.0 + base / 33 + random.uniform(-0.3, 0.3))), 2)

    students = [s | {"index": i} for i, s in enumerate(students) if any(e["student"] == i for e in enrollments)]
    out = Path(web) / "database" / "data"
    out.mkdir(parents=True, exist_ok=True)
    (out / "demo.json").write_text(json.dumps({"students": students, "courses": courses,
                                               "enrollments": enrollments}, indent=1))
    Path(samples).mkdir(parents=True, exist_ok=True)
    with open(Path(samples) / "activity-weeks-10-13.csv", "w", newline="") as f:
        w = csv.writer(f)
        w.writerow(["student_code", "course_code", "week", "lms_clicks", "sessions_attended", "sessions_held"])
        w.writerows(activity_rows)
    with open(Path(samples) / "results-weeks-10-13.csv", "w", newline="") as f:
        w = csv.writer(f)
        w.writerow(["student_code", "course_code", "assessment", "submitted_week", "score"])
        w.writerows(result_rows)
    print(f"{len(students)} students, {len(courses)} courses, {len(enrollments)} enrollments, "
          f"{len(activity_rows)} activity rows, {len(result_rows)} result rows")


if __name__ == "__main__":
    main(*sys.argv[1:5])

# SPRS: Student Performance Prediction and Recommendation System

[![CI](https://github.com/YousefxHazem/sprs/actions/workflows/ci.yml/badge.svg)](https://github.com/YousefxHazem/sprs/actions/workflows/ci.yml)

Most universities find out a student is struggling when the final grade comes in, and by then it's too late to help. SPRS looks at attendance, LMS activity and marks every week, flags the students who are at risk of failing or dropping out, and tells advisors and instructors why, and what to do about it.

Designed and built by **Yousef Hazem Abdulwahed**.

## Skills this project shows

- **Machine learning, start to finish.** Data preparation, feature engineering, comparing twelve models with grouped cross validation, and testing on a semester the model never saw.
- **Explainable AI.** Uses SHAP to turn every prediction into plain sentences, so staff can see why a student was flagged, not just that they were.
- **AI as a live service.** The XGBoost model runs in its own Python Flask service that the Laravel site calls over a secured API, the way ML is usually deployed in production.
- **Two languages, one system.** PHP with Laravel 13 for the web app and Python for the ML, talking to each other cleanly.
- **Turning predictions into action.** A rules engine that turns each risk into a task with an owner and a deadline, plus cases, alerts and follow ups.
- **Security and accountability.** Four roles with their own access, sign in throttling, and an audit log that can't be edited.
- **Working with real data.** Built on a published research dataset (OULAD) and reshaped to fit a real university semester.
- **DevOps.** Runs anywhere with Docker and docker compose, and GitHub Actions runs the tests and builds the Docker image on every push.
- **Easy to run.** A portable build for Mac and Windows with PHP and Python bundled in, so it runs with one click and no internet.

![Overview dashboard](docs/screenshots/overview.png)

## What it does

Every week, SPRS gives each student in each course a risk level. It doesn't just say "high risk" and leave you guessing. It explains the prediction in plain sentences, like "No LMS activity in the last 6 weeks" or "0% of assessments due so far have been submitted".

Then it suggests what to do. Ten rules turn each prediction into actions, and every action says who should do it and by when. Advisors open cases, write notes and record what happened, so you can see whether the support actually helped.

There are four roles: administrator, advisor, instructor and student. Each one has its own dashboard. Admins also get CSV import, reports you can export as CSV or PDF, a nightly prediction schedule, alerts, and an audit log that nobody can edit.

| A student's risk page | Sign in |
|---|---|
| ![Student risk page](docs/screenshots/student.png) | ![Sign in](docs/screenshots/login.png) |

## The model

I compared twelve models, from Logistic Regression to XGBoost, with 5 fold cross validation grouped by student so the same student never ends up in both training and testing. XGBoost came out on top. I then tested it on a whole semester it had never seen:

| Week of the semester | Accuracy | ROC AUC |
|---|---|---|
| Week 9 | 85.1% | 0.910 |
| Week 13 | 90.7% | |

Early in the semester there isn't much data yet, so predictions before week 9 are less accurate, and SPRS labels them as early predictions. SHAP explains each one.

38 automated tests and 20 system test cases pass, and a small usability test gave a SUS score of 68.3.

## Built with

Laravel (PHP) for the website, SQLite or MySQL for the database, and a separate Python service with Flask that runs the XGBoost model and SHAP. The models were built with scikit-learn and pandas.

## Run it

Download the ready to run zip for Mac or Windows from the **Releases** page and unzip it. Open **Start Here** and double click **Start on Mac** or **Start on Windows**. There's nothing to install and no commands to type. It takes about a minute the first time, then the browser opens SPRS on its own.

A few things to know:

- The Mac version is for Apple Silicon Macs.
- On Windows it works best from a short folder path, like `C:\SPRS`.
- Before a demo, double click **Reset Demo** once so all the dates start from today.

Demo accounts all use the password `password`:

| Role | Sign in with |
|---|---|
| Administrator | yousef@sprs.test |
| Advisor | huda.almansoori@sprs.test |
| Instructor | amal.alsadah@sprs.test |
| Student | 20233197544 |

### With Docker

If you have Docker, run this in the project folder:

```bash
docker compose up --build
```

Then open http://localhost:8000. The first start builds the demo data, so give it a minute. The demo accounts are in the table above. Your data is kept in a Docker volume between runs. To use the AI, put your key in a `.env` file next to `docker-compose.yml` (for example `ANTHROPIC_API_KEY=...`). The file is never uploaded.

## Running from the source code

You'll need PHP 8.3 with Composer and Python 3.11 or newer.

```bash
cd app
./scripts/setup.sh sqlite     # Windows: scripts\setup-windows.bat sqlite
./scripts/start.sh            # Windows: scripts\start-windows.bat
```

Then open http://localhost:8000.

```
app/web/     Laravel app: dashboards, rules, alerts, cases, reports, audit log
app/ml/      feature builder, training, the prediction service, tests, the trained model
app/data/    sample CSV files for trying the import (weeks 10 to 13)
Start Here/  one click start for Mac and Windows
```

## Dataset and credit

The model is trained on the **Open University Learning Analytics Dataset (OULAD)**. Its courses are mapped onto a 15 week semester, and the demo uses real, anonymised OULAD records with made up names.

Kuzilek, J., Hlosta, M., & Zdrahal, Z. (2017). Open University Learning Analytics dataset. *Scientific Data, 4*, 170171. https://doi.org/10.1038/sdata.2017.171

OULAD is shared under the [Creative Commons Attribution 4.0 International licence (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/) and you can get it from the [UCI Machine Learning Repository](https://archive.ics.uci.edu/dataset/349/open+university+learning+analytics+dataset). For this project I changed it: the courses were renamed, students got made up names, and the weeks were mapped onto a 15 week semester. See `app/data/README.md` if you want to retrain the model.

## Licence

The code is MIT, see [LICENSE](LICENSE). The OULAD data keeps its own CC BY 4.0 licence.

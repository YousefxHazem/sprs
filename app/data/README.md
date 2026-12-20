# Data

`import-samples/` holds real OULAD data for weeks 10 to 13 for the demo students, in the
platform's import format.

The raw OULAD files are not included. They are 46 MB, and the trained model is already in
`ml/artifacts`. To retrain:
1. Download the dataset from the UCI Machine Learning Repository
   (https://archive.ics.uci.edu/dataset/349/open+university+learning+analytics+dataset).
2. Unzip it to `data/oulad`.
3. Run:

```
python ml/prepare_oulad.py data/oulad data/records.jsonl
python ml/train.py data/records.jsonl ml/artifacts
python ml/build_demo_data.py data/oulad data/records.jsonl web data/import-samples
```

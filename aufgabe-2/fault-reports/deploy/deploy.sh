#!/usr/bin/env bash
# Deploys the app to Google Cloud Run (Part C step 6b): builds and pushes the
# image, runs the database migrations as the Cloud Run job "migrate", and only
# if they succeed deploys the new version of the service. The one-time setup it
# needs is in the README ("Deploy to Cloud Run"). The facts behind the flags are
# in docs/research.md, topic 12 (IDs in brackets).
set -euo pipefail

# Work in the app folder (the parent of deploy/), wherever this is started from.
cd "$(dirname "$0")/.."

REGION=europe-west1
REPOSITORY=fault-reports
SERVICE=fault-reports
JOB=migrate
ENV_FILE=deploy/production.env.yaml
# The secret versions the app uses. Pinned rather than "latest", as Google
# recommends, because a version is read only when an instance starts [G14].
# After adding a new version (gcloud secrets versions add), raise the number
# here and deploy again.
APP_KEY_VERSION=1
DB_URL_VERSION=1
ANTHROPIC_API_KEY_VERSION=1

PROJECT=$(gcloud config get-value project 2>/dev/null)
if [ -z "$PROJECT" ]; then
    echo "No Google Cloud project set: gcloud config set project PROJECT_ID" >&2
    exit 1
fi
if [ ! -f "$ENV_FILE" ]; then
    echo "$ENV_FILE is missing: copy deploy/production.env.example.yaml and fill it in." >&2
    exit 1
fi
# The image is tagged with the commit, so it must contain exactly that commit.
if [ -n "$(git status --porcelain -- .)" ]; then
    echo "This folder has uncommitted changes. Commit them first." >&2
    exit 1
fi

TAG=$(git rev-parse --short HEAD)
IMAGE="$REGION-docker.pkg.dev/$PROJECT/$REPOSITORY/app:$TAG"

echo "== Building and pushing $IMAGE"
docker build -t "$IMAGE" .
docker push "$IMAGE"

echo "== Running the migrations (Cloud Run job $JOB)"
# The job uses the same image and settings as the service, but its own service
# account, which may read only DB_URL; migrations don't need APP_KEY. No
# retries: a failed migration should be looked at, not repeated [G83].
gcloud run jobs deploy "$JOB" \
    --region="$REGION" \
    --image="$IMAGE" \
    --service-account="fault-reports-migrate@$PROJECT.iam.gserviceaccount.com" \
    --env-vars-file="$ENV_FILE" \
    --set-secrets="DB_URL=DB_URL:$DB_URL_VERSION" \
    --command=php \
    --args=artisan,migrate,--force \
    --max-retries=0 \
    --wait

# Google doesn't document gcloud's exit status for a failed execution [G84,
# G86], so the result is read from the execution itself: 1 task must have
# succeeded [G87].
SUCCEEDED=$(gcloud run jobs executions describe-latest --job="$JOB" --region="$REGION" \
    --format='value(status.succeededCount)')
if [ "$SUCCEEDED" != "1" ]; then
    echo "The migrations didn't succeed; the service was not deployed." >&2
    echo "See the logs of job $JOB in the Cloud Run console." >&2
    exit 1
fi

echo "== Deploying the service $SERVICE"
# - --env-vars-file replaces all variables on every deploy, so the file is the
#   complete configuration [G72]; the secrets come from Secret Manager [G14]
# - at most 2 instances [G21], 10 requests at a time each (review R8 of 6a:
#   Apache's workers need about 30-40 MB each, the instance has 512 MiB [G76])
# - a request may take at most 60 seconds [G72]
# - anyone may open the website: Google's recommended way for a public
#   service [G74]
# - a new version only gets traffic once /up answers, i.e. the app runs and
#   reaches the database [G78, G79]
gcloud run deploy "$SERVICE" \
    --region="$REGION" \
    --image="$IMAGE" \
    --service-account="fault-reports-run@$PROJECT.iam.gserviceaccount.com" \
    --env-vars-file="$ENV_FILE" \
    --set-secrets="APP_KEY=APP_KEY:$APP_KEY_VERSION,DB_URL=DB_URL:$DB_URL_VERSION,ANTHROPIC_API_KEY=ANTHROPIC_API_KEY:$ANTHROPIC_API_KEY_VERSION" \
    --min=0 \
    --max=2 \
    --concurrency=10 \
    --timeout=60 \
    --no-invoker-iam-check \
    --startup-probe=httpGet.path=/up,timeoutSeconds=5,periodSeconds=10,failureThreshold=6

echo "== Done"
echo "Image: $(docker image inspect --format '{{index .RepoDigests 0}}' "$IMAGE" 2>/dev/null || echo "$IMAGE")"
echo "URL:   $(gcloud run services describe "$SERVICE" --region="$REGION" --format='value(status.url)')"

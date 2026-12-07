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
# here and deploy again. A project set up from the README starts each secret at
# version 1; here DB_URL is at 2 since step 6c (sslmode=verify-full).
APP_KEY_VERSION=1
DB_URL_VERSION=2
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

# Each pinned secret version must exist and be enabled; otherwise the job or
# the service would fail only after the build and push (review R3 of step 6c).
# This reads the version's state, never its value.
require_secret_version() {
    local state
    state=$(gcloud secrets versions describe "$2" --secret="$1" --format='value(state)' 2>/dev/null || true)
    if [ "$state" != "ENABLED" ]; then
        echo "Secret $1, version $2: ${state:-not found}. Add that version or change the number at the top." >&2
        exit 1
    fi
}
require_secret_version APP_KEY "$APP_KEY_VERSION"
require_secret_version DB_URL "$DB_URL_VERSION"
require_secret_version ANTHROPIC_API_KEY "$ANTHROPIC_API_KEY_VERSION"

TAG=$(git rev-parse --short HEAD)
IMAGE="$REGION-docker.pkg.dev/$PROJECT/$REPOSITORY/app:$TAG"

echo "== Building and pushing $IMAGE"
# --platform: Cloud Run runs only Linux x86_64 images [G23], also when this is
# built on a machine with another CPU. --provenance=false: one image per push;
# Docker would otherwise add a provenance attestation as a second entry, and
# the registry's cleanup rule ("keep the newest 3") counts entries (review R1).
docker build --platform=linux/amd64 --provenance=false -t "$IMAGE" .
docker push "$IMAGE"

echo "== Running the migrations (Cloud Run job $JOB)"
# The job uses the same image and settings as the service, but its own service
# account, which may read only DB_URL; migrations don't need APP_KEY. No
# retries: a failed migration should be looked at, not repeated [G83].
# --execute-now runs the job right after the update; --wait waits for the end
# and exits with status 1 if the execution failed (measured on 2026-12-07), so
# set -e stops the script there.
gcloud run jobs deploy "$JOB" \
    --region="$REGION" \
    --image="$IMAGE" \
    --service-account="fault-reports-migrate@$PROJECT.iam.gserviceaccount.com" \
    --env-vars-file="$ENV_FILE" \
    --set-secrets="DB_URL=DB_URL:$DB_URL_VERSION" \
    --command=php \
    --args=artisan,migrate,--force \
    --max-retries=0 \
    --execute-now \
    --wait

# A second safeguard: read the result from the execution itself; its 1 task
# must have succeeded [G87]. (Google doesn't document the exit status of --wait
# [G84, G86]; it was measured, see above.)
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
# - at most 2 instances [G21], 10 requests at a time each instead of 80 (review
#   R8 of 6a): measured locally on 2026-12-07, the container used about 99 MiB
#   with 10 parallel clients (17 Apache processes); an instance has 512 MiB [G76]
# - a request may take at most 60 seconds [G72]
# - anyone may open the website: Google's recommended way for a public
#   service [G74]
# - a new version only gets traffic once /up answers, i.e. the app runs and
#   reaches the database [G78, G79]: every 10 seconds, each try may take 5
#   (Neon may need a moment to wake up), and after 6 failed tries (60 seconds)
#   the instance is stopped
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
# The image the new revision really runs, by digest (review R7).
REVISION=$(gcloud run services describe "$SERVICE" --region="$REGION" \
    --format='value(status.latestReadyRevisionName)')
echo "Revision: $REVISION"
echo "Image:    $(gcloud run revisions describe "$REVISION" --region="$REGION" --format='value(status.imageDigest)')"
# The fixed address (APP_URL, Firebase's authorized domain). Cloud Run also
# gives the service a second, hash-based address [G24].
NUMBER=$(gcloud projects describe "$PROJECT" --format='value(projectNumber)')
echo "URL:      https://$SERVICE-$NUMBER.$REGION.run.app"

pipeline {
    agent any

    environment {
        IMAGE_REPO                   = 'sems'
        CONTAINER                    = 'sems'
        VOLUME                       = 'sems-data'
        DATA_DIR                     = '/data'
        HOST_PORT                    = '14004'

        // QA test server behind the host nginx, which ends TLS and proxies to HOST_PORT.
        APP_NAME                     = 'Scoring and Event Monitoring System'
        APP_ENV                      = 'local'
        APP_KEY                      = 'base64:8ZSeDPEZM0LTpL+dGZrOSM5bzAz5+EMzciwzB6zit6w='
        APP_DEBUG                    = 'false'
        APP_URL                      = 'https://test.sems-nddu.site'
        TRUSTED_PROXIES              = '172.16.0.0/12'
        APP_LOCALE                   = 'en'
        LOG_CHANNEL                  = 'stack'
        LOG_LEVEL                    = 'info'

        DB_CONNECTION                = 'mysql'
        DB_HOST                      = 'host.docker.internal'
        DB_PORT                      = '3306'
        DB_DATABASE                  = 'sems-db-testing'
        DB_FOREIGN_KEYS              = 'true'
        DB_USERNAME                  = 'laravel'
        DB_PASSWORD                  = 'your_database_password'
        SESSION_DRIVER               = 'database'
        SESSION_SECURE_COOKIE        = 'true'
        SESSION_EXPIRE_ON_CLOSE      = 'true'
        CACHE_STORE                  = 'database'
        QUEUE_CONNECTION             = 'database'
        FILESYSTEM_DISK              = 'local'
        BROADCAST_CONNECTION         = 'log'
        MAIL_MAILER                  = 'log'

        SEMS_LOCAL_ACCOUNTS_PASSWORD = 'Sems-Live-Testing-2026'
        SEMS_SUPERADMIN_PASSWORD     = 'iamderick'
        SEMS_SEED_ON_FIRST_BOOT      = 'true'

        // Test-only bot, like the other secrets here (D100). Rotate it in BotFather if it leaks.
        TELEGRAM_BOT_TOKEN           = '8853783304:AAGrdqa7bd2DD5N0flSMspSVv3EXB6hDGX0'
        TELEGRAM_BOT_USERNAME        = 'SEMSDevBot'
        TELEGRAM_WEBHOOK_SECRET      = '2a52afef1d5d27acad7eb0c8975e3387873cf364cfa0b0b9235f95ee7786b893'
        TELEGRAM_AUTHORIZED_USERS    = 'artoria_910'
    }

    options {
        timestamps()
        disableConcurrentBuilds()
        buildDiscarder(logRotator(numToKeepStr: '20'))
    }

    stages {
        stage('Build image') {
            steps {
                sh '''
                    set -eu
                    docker build \
                      -t "${IMAGE_REPO}:${BUILD_NUMBER}" \
                      -t "${IMAGE_REPO}:latest" \
                      .
                '''
            }
        }

        stage('Prepare volume') {
            steps {
                sh '''
                    set -eu
                    docker volume create "${VOLUME}" >/dev/null
                    # The entrypoint creates SQLite only if it does not exist.
                    # Do not pre-touch it here: first-boot seeding needs that signal.
                '''
            }
        }

        stage('Deploy') {
            steps {
                sh '''
                    set -eu

                    docker rm -f "${CONTAINER}" 2>/dev/null || true

                    docker run -d \
                      --name "${CONTAINER}" \
                      --restart unless-stopped \
                      -p "${HOST_PORT}:80" \
                      -v "${VOLUME}:${DATA_DIR}" \
                      --add-host=host.docker.internal:host-gateway \
                      -e APP_NAME -e APP_ENV -e APP_KEY -e APP_DEBUG \
                      -e APP_URL -e TRUSTED_PROXIES -e APP_LOCALE -e LOG_CHANNEL -e LOG_LEVEL \
                      -e DB_CONNECTION -e DB_HOST -e DB_PORT \
                      -e DB_DATABASE -e DB_USERNAME -e DB_PASSWORD \
                      -e DB_FOREIGN_KEYS \
                      -e SESSION_DRIVER -e SESSION_SECURE_COOKIE -e SESSION_EXPIRE_ON_CLOSE \
                      -e CACHE_STORE -e QUEUE_CONNECTION -e FILESYSTEM_DISK \
                      -e BROADCAST_CONNECTION -e MAIL_MAILER \
                      -e SEMS_LOCAL_ACCOUNTS_PASSWORD \
                      -e SEMS_SEED_ON_FIRST_BOOT \
                      -e SEMS_SUPERADMIN_PASSWORD \
                      -e TELEGRAM_BOT_TOKEN -e TELEGRAM_BOT_USERNAME \
                      -e TELEGRAM_WEBHOOK_SECRET -e TELEGRAM_AUTHORIZED_USERS \
                      "${IMAGE_REPO}:${BUILD_NUMBER}"
                '''
            }
        }

        stage('Verify health') {
            steps {
                sh '''
                    set -eu
                    for i in $(seq 1 60); do
                        RUNNING=$(docker inspect --format '{{.State.Running}}' "${CONTAINER}" 2>/dev/null || echo false)
                        if [ "$RUNNING" != "true" ]; then
                            echo 'Container exited during startup'
                            exit 1
                        fi
                        if docker exec "${CONTAINER}" curl -fsS \
                            http://127.0.0.1/api/v1/health >/dev/null 2>&1; then
                            echo "SEMS testing healthy: ${IMAGE_REPO}:${BUILD_NUMBER}"
                            exit 0
                        fi
                        echo "Waiting for health check ($i/60)"
                        sleep 2
                    done
                    echo 'SEMS health check timed out'
                    exit 1
                '''
            }
        }
    }

    post {
        success {
            echo 'SEMS testing deployment succeeded.'
        }
        failure {
            echo 'SEMS testing deployment failed.'
            sh 'docker logs --tail 200 "${CONTAINER}" 2>/dev/null || true'
        }
    }
}

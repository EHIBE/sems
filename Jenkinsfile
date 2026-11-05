pipeline {
    agent any

    environment {
        IMAGE     = 'sems:latest'
        CONTAINER = 'sems'
        DATA_DIR  = '/data'

        APP_NAME     = 'Scoring and Event Monitoring System'
        APP_ENV      = 'local'
        APP_KEY      = 'base64:8ZSeDPEZM0LTpL+dGZrOSM5bzAz5+EMzciwzB6zit6w='
        APP_DEBUG    = 'false'
        APP_URL      = 'http://localhost:14003'
        APP_LOCALE   = 'en'
        LOG_CHANNEL  = 'stack'
        LOG_LEVEL    = 'info'

        DB_CONNECTION = 'sqlite'
        DB_DATABASE   = '/data/database/database.sqlite'
        DB_FOREIGN_KEYS = 'true'

        SESSION_DRIVER        = 'database'
        SESSION_SECURE_COOKIE = 'false'
        CACHE_STORE           = 'database'
        QUEUE_CONNECTION      = 'database'
        FILESYSTEM_DISK       = 'local'
        BROADCAST_CONNECTION  = 'log'
        MAIL_MAILER           = 'log'

        SEMS_LOCAL_ACCOUNTS_PASSWORD = 'Sems-Live-Testing-2026'
        SEMS_SEED_ON_FIRST_BOOT      = 'true'
    }

    options {
        timestamps()
        disableConcurrentBuilds()
        buildDiscarder(logRotator(numToKeepStr: '20'))
    }

    stages {
        stage('Build image') {
            steps {
                sh "docker build -t ${IMAGE} ."
            }
        }

        stage('Deploy') {
            steps {
                sh """
                    docker rm -f ${CONTAINER} 2>/dev/null || true
                    docker run -d --name ${CONTAINER} \\
                      --restart unless-stopped \\
                      -p 14003:80 \\
                      -v sems-data:${DATA_DIR} \\
                      -e APP_NAME="\${APP_NAME}" \\
                      -e APP_ENV="\${APP_ENV}" \\
                      -e APP_KEY="\${APP_KEY}" \\
                      -e APP_DEBUG="\${APP_DEBUG}" \\
                      -e APP_URL="\${APP_URL}" \\
                      -e APP_LOCALE="\${APP_LOCALE}" \\
                      -e LOG_CHANNEL="\${LOG_CHANNEL}" \\
                      -e LOG_LEVEL="\${LOG_LEVEL}" \\
                      -e DB_CONNECTION="\${DB_CONNECTION}" \\
                      -e DB_DATABASE="\${DB_DATABASE}" \\
                      -e DB_FOREIGN_KEYS="\${DB_FOREIGN_KEYS}" \\
                      -e SESSION_DRIVER="\${SESSION_DRIVER}" \\
                      -e SESSION_SECURE_COOKIE="\${SESSION_SECURE_COOKIE}" \\
                      -e CACHE_STORE="\${CACHE_STORE}" \\
                      -e QUEUE_CONNECTION="\${QUEUE_CONNECTION}" \\
                      -e FILESYSTEM_DISK="\${FILESYSTEM_DISK}" \\
                      -e BROADCAST_CONNECTION="\${BROADCAST_CONNECTION}" \\
                      -e MAIL_MAILER="\${MAIL_MAILER}" \\
                      -e SEMS_LOCAL_ACCOUNTS_PASSWORD="\${SEMS_LOCAL_ACCOUNTS_PASSWORD}" \\
                      -e SEMS_SEED_ON_FIRST_BOOT="\${SEMS_SEED_ON_FIRST_BOOT}" \\
                      ${IMAGE}
                """
            }
        }

        stage('Verify health') {
            steps {
                sh '''
                    for i in $(seq 1 60); do
                        if docker exec ${CONTAINER} curl -fsS http://127.0.0.1/api/v1/health >/dev/null; then
                            echo 'app is healthy'
                            exit 0
                        fi
                        echo "waiting for app to come up... ($i/60)"
                        sleep 2
                    done
                    echo 'app did not become healthy in 120s'
                    exit 1
                '''
            }
        }
    }

    post {
        failure {
            echo 'Deploy FAILED — container logs:'
            sh 'docker logs --tail 200 sems || true'
        }
        always {
            sh 'docker image prune -f || true'
        }
    }
}

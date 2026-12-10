pipeline {
    agent any

    options {
        skipDefaultCheckout(true)
        disableConcurrentBuilds()
    }

    triggers { githubPush() }   // GitHub webhook (via ngrok) starts the build

    environment {
        IMAGE_REPO           = 'zm502/helpdesk' 
        TAG                  = "${BUILD_NUMBER}"

        DOCKERHUB_CREDENTIALS = credentials('DockerHub')

        COMPOSE_PROJECT_NAME = 'helpdesk-ci'
        WEB_PORT             = '18081'

        DB_PASSWORD          = credentials('helpdesk-db-password')        
        DB_ROOT_PASSWORD     = credentials('helpdesk-db-root-password')   

        DOCKERHUB            = credentials('DockerHub')
    }

    stages {
        stage('Checkout') {
            steps {
                dir('src') { checkout scm }
            }
        }
       
        
        stage('Build') {
            steps {
                dir('src') {
                    sh 'docker compose down -v --remove-orphans || true'
                    sh 'docker compose build web'
                }
            }
        }


        stage('Run Containers') {
            steps {
                dir('src') {
                    sh 'docker compose up -d --no-build'
                    sh 'docker compose ps -a'
                    sh 'docker compose logs --tail=50 web'
                }
            }
        }

       stage('PHP Syntax Check') {
            steps {
                dir('src') {
                    echo 'Checking PHP files for syntax errors'

                    sh '''
                        docker compose exec -T web sh -c \
                        "find /var/www/html -name '*.php' -print0 | xargs -0 -r -n1 php -l"
                    '''
                }
            }
        }

        stage('Smoke Test') {
            steps {
                dir('src') {
                    echo 'Testing Helpdesk application health endpoint'

                    sh '''
                        for i in $(seq 1 20); do

                            if curl -fsS http://localhost:${WEB_PORT}/health.php \
                                -o health-response.json; then

                                if grep -q '"status":"ok"' health-response.json; then
                                    echo "Smoke test passed!"
                                    cat health-response.json
                                    exit 0
                                fi
                            fi

                            echo "Application not ready yet. Attempt $i/20"
                            sleep 3
                        done

                        echo "Smoke test failed!"
                        cat health-response.json 2>/dev/null || true
                        exit 1
                    '''
                }
            }
        }

       

        stage('Push to Docker Hub') {
            steps {
                dir('src') {
                    sh '''
                        set +x
                        echo "$DOCKERHUB_PSW" | docker login -u "$DOCKERHUB_USR" --password-stdin
                        docker tag "$IMAGE_REPO:$TAG" "$IMAGE_REPO:latest"
                        docker push "$IMAGE_REPO:$TAG"
                        docker push "$IMAGE_REPO:latest"
                        docker logout
                    '''
                }
            }
        }
    }

    post {
        always {
            dir('src') {
                sh 'docker compose ps -a || true'
                sh 'docker compose logs --tail=20 || true'
                sh 'docker compose down -v --remove-orphans || true'
                sh 'docker builder prune -f || true'
            }
        }
        success {
             echo "Pipeline passed. Image: ${IMAGE_REPO}:${TAG}"
         }
        failure {
             echo 'Pipeline failed. Nothing was published.'
         }
    }
}

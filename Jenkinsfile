pipeline {
    agent any

    options {
        skipDefaultCheckout(true)
        disableConcurrentBuilds()
    }

    triggers { githubPush() }   // GitHub webhook (via ngrok) starts the build

    environment {
        IMAGE_REPO           = 'zm502/helpdesk' 
        DOCKERHUB_CREDENTIALS = credentials('DockerHub')
        DOCKERHUB_USERNAME = 'zm502'         
        TAG                  = "${env.BUILD_NUMBER}"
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
        
        stage('Prepare') {
            steps {
                echo 'Preparing application for Docker'

                sh '''
                    mkdir -p ci-runtime
                    cp ci-source/Dockerfile ci-runtime/
                    cp ci-source/docker-compose.yml ci-runtime/
                    cp -r ci-source/site/. ci-runtime/site/ 2>/dev/null ||
                    {
                        mkdir -p ci-runtime/site
                        cp -r ci-source/site/. ci-runtime/site/
                    }
                '''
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
                    sh 'docker compose ps'
                }
            }
        }

        stage('Test') {
            steps {
                dir('src') {
                    echo 'Syntax check of every PHP file'
                    sh 'docker compose exec -T web sh -c "find /var/www/html -name \'*.php\' -exec php -l {} \;"'

                    echo 'Automated test: submit a ticket and see its status'
                    sh 'docker compose cp tests/integration.php web:/tmp/integration.php'
                    sh 'docker compose exec -T web php /tmp/integration.php flow'
                }
            }
        }

        stage('Failure Test: database down') {
            steps {
                dir('src') {
                    sh 'docker compose stop db'
                    sh 'docker compose exec -T web php /tmp/integration.php dbdown'
                    sh 'docker compose start db'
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
        success { echo "Pipeline passed. Image: ${IMAGE_REPO}:${TAG}" }
        failure { echo 'Pipeline failed. Nothing was published.' }
    }
}

pipeline {
    agent any

    options {
        skipDefaultCheckout(true)
        disableConcurrentBuilds()
    }

    triggers {
         githubPush() 
    }   // GitHub webhook (via ngrok) starts the build

    environment {
        IMAGE_REPO           = 'zm502/helpdesk' 
        TAG                  = "${BUILD_NUMBER}"

        DOCKERHUB_CREDENTIALS = credentials('DockerHub')

        COMPOSE_PROJECT_NAME = 'helpdesk-ci'
        WEB_PORT             = '8081'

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
                    sh 'docker rm -f helpdesk-ci-db-1 helpdesk-ci-web-1 || true'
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
                docker compose exec -T web php -r '
                    $response = @file_get_contents("http://127.0.0.1/health.php");

                    if ($response === false || strpos($response, "\\"status\\":\\"ok\\"") === false) {
                        fwrite(STDERR, "Smoke test failed. Response: " . var_export($response, true) . PHP_EOL);
                        exit(1);
                    }

                    echo "Smoke test passed: " . $response . PHP_EOL;
                '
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
                stage('Trigger Deployment') {
            steps {
                echo "Starting the staging and production deployment for build ${TAG}"
                build job: 'Workshop9-Ansible',
                      parameters: [string(name: 'IMAGE_TAG', value: "${env.TAG}")],
                      wait: false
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
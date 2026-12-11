docker build . -f ./deploy/dockerfile -t laravel:v5

docker tag laravel:v5 docker.io/nahid35/laravel:v5

docker push docker.io/nahid35/laravel:v5


kubectl apply -f mysql-deployment.yaml

kubectl apply -f deploy/app/secret.yml

kubectl apply -f deploy/app/deploy.yml

kubectl apply -f deploy/app/service.yml

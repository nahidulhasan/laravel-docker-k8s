docker build . -f ./deploy/dockerfile -t laravel:v6

docker tag laravel:v6 docker.io/nahid35/laravel:v6

docker push docker.io/nahid35/laravel:v6


kubectl apply -f mysql-deployment.yaml

kubectl apply -f deploy/app/secret.yml

kubectl apply -f deploy/app/deploy.yml

kubectl apply -f deploy/app/service.yml

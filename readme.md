

# Laravel-docker-kubernetes

Laravel 13, PHP 8.4 and MySQL 8.4.

From here you will be able to know that how you will run your  Laravel project using Docker and how you will deploy using Kubernetes(minikube) 

### Run the project using docker

``` 
Clone the project
 ```
 
 Now run the following command from your terminal one by one. Running the commands be sure that you have installed docker.You will get install instructions from this
 [link](https://docs.docker.com/)

```sh
docker compose up -d --build

```

This starts MySQL, creates the database tables and then starts the app.

Now browse project 

 ```
 http://localhost:8083/
```

Register a new account and you will land on your dashboard.

To run the tests:

```sh
docker build . -f ./deploy/dockerfile --target test -t laravel:test
docker run --rm laravel:test
```
 
### Deploy the project using Kubernetes

At first build image running the command:

```sh
docker build . -f ./deploy/dockerfile -t laravel:v6

```

Now login in docker hub. Running the command be sure that you have created an account in docker hub. If not go to the 
[link](https://hub.docker.com/) and create account.

 ```
 docker login
 ```

Now run the following command for Pushing image in docker registry.In the command nahid35 is my docker id and laravel is repository name and v6 is tag name.
Modify command according to your docker id, repository name and tag name.

```
docker tag laravel:v6 docker.io/nahid35/laravel:v6
```

```
docker push docker.io/nahid35/laravel:v6
```

Now run minikube. Running the commands be sure that you have installed minikube.
If not installed, you can get install instructions from this [link](https://kubernetes.io/docs/tasks/tools/install-minikube/)

```
minikube start
```

Now run the following commands for deploying App from your project directory :

```
alias kubectl="minikube kubectl --"

kubectl apply -f mysql-deployment.yaml

kubectl apply -f deploy/app/secret.yml

kubectl apply -f deploy/app/deploy.yml

kubectl apply -f deploy/app/service.yml
``` 

Now run the following commands to see minikube dashboard:

```
minikube dashboard
```

You will get this url :

```
http://192.168.99.100:30000/#!/overview?namespace=default
```


``` 
kubectl get svc
```

Running above command you will get following information:


NAME     |     TYPE      |     CLUSTER-IP  |  EXTERNAL-IP   |  PORT(S)   |     AGE
---------|---------------|-----------------|----------------|------------|----------
kubernetes  |  ClusterIP  |    10.0.0.1   |  <none>      |  443/TCP      |  27d
laravel-api  | LoadBalancer  | 10.0.0.11  |  <pending>   |  80:32676/TCP  |  4m


``` 
minikube service list
```

Running above command you will get following information:


|      NAMESPACE       |           NAME            |   TARGET PORT   |            URL            |
|----------------------|---------------------------|-----------------|---------------------------|
| default              | kubernetes                | No node port    |
| default              | laravel-api               | pat-api-port/80 | http://192.168.49.2:31223 |
| kube-system          | kube-dns                  | No node port    |
| kube-system          | metrics-server            | No node port    |
| kubernetes-dashboard | dashboard-metrics-scraper | No node port    |
| kubernetes-dashboard | kubernetes-dashboard      | No node port    |


Now you can browse your project using following url :
 

```
 http://192.168.49.2:31223
``` 

### Extra Note :

> - If you want to use different database or different port etc, You have to change in the docker-compose.yml file.

> - The app settings for Kubernetes are in `deploy/app/secret.yml`, and for Docker Compose in `deploy/compose.env`. After editing `secret.yml`, apply it again and run `kubectl rollout restart deploy/laravel`.

> - The passwords and `APP_KEY` in this repository are sample values. Change them before using this anywhere real.

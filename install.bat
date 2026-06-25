docker exec -it maruka-app composer install
docker exec -it maruka-app php artisan storage:link
docker exec -it maruka-app php artisan migrate
docker exec -it maruka-app php artisan migrate --seed
docker exec -it maruka-app chmod -R 777 storage bootstrap/cache
docker exec -it maruka-app npm install
docker exec -it maruka-app npm run build
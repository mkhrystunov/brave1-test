# Testing
run `docker compose exec database mysql -uroot -p"${MYSQL_ROOT_PASSWORD:-root_password}" -e "
CREATE DATABASE IF NOT EXISTS app_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON app_test.* TO 'app'@'%';
FLUSH PRIVILEGES;
"
` to allow app user to create database

run `symfony console --env=test doctrine:database:create` to create database
run `symfony console --env=test doctrine:migrations:migrate` to migrate database

run `symfony php ./vendor/bin/phpunit` to run tests

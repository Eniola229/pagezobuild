composer require laravel/socialite pragmarx/google2fa bacon/bacon-qr-code aws/aws-sdk-php barryvdh/laravel-dompdf
composer require minishlink/web-push

php artisan migrate

php artisan queue:work --queue=default,newsletters
php artisan queue:restart 

php artisan schedule:work

php artisan serve



FOR TESTING 
php artisan optimize:clear
php artisan serve --host=localhost --port=8000

<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class ErrorController extends Controller
{
    public function notFound(): string
    {
        http_response_code(404);
        return $this->view('errors/404', ['title' => 'Sayfa bulunamadı'], 'blank');
    }

    public function serverError(): string
    {
        http_response_code(500);
        return $this->view('errors/500', ['title' => 'Bir hata oluştu'], 'blank');
    }
}

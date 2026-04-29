<?php
// ============================================================
// FILE    : core/BaseController.php
// PURPOSE : Base class untuk semua controller.
//           Menyediakan render(), json(), dan redirect() helper.
// ============================================================
abstract class BaseController
{
    // ============================
    // FUNCTION : render
    // PURPOSE  : Load view dengan layout dan data
    // INPUT    : $view    (string) - path view relatif dari app/views/
    //            $data    (array)  - variabel yang di-extract ke view
    //            $layout  (string) - nama layout (main | auth | print)
    // OUTPUT   : void (output HTML)
    // ============================
    protected function render(string $view, array $data = [], string $layout = 'main'): void
    {
        extract($data);                                          // buat variabel dari array
        $contentView = APP_PATH . "/views/{$view}.php";         // path view konten
        require APP_PATH . "/views/layouts/{$layout}.php";      // layout membungkus konten
    }

    // ============================
    // FUNCTION : json
    // PURPOSE  : Kirim response JSON dan stop eksekusi
    // INPUT    : $data   (mixed) - data yang di-encode
    //            $status (int)   - HTTP status code
    // OUTPUT   : void
    // ============================
    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    // ============================
    // FUNCTION : redirect
    // PURPOSE  : Redirect ke URL dan stop eksekusi
    // INPUT    : $to (string) - URL tujuan
    // OUTPUT   : void
    // ============================
    protected function redirect(string $to): void
    {
        header("Location: $to");
        exit;
    }

    // ============================
    // FUNCTION : back
    // PURPOSE  : Redirect ke halaman sebelumnya
    // OUTPUT   : void
    // ============================
    protected function back(): void
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/index.php?p=dashboard';
        $this->redirect($ref);
    }
}
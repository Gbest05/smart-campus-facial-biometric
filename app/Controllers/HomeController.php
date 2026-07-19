<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Setting;

class HomeController extends Controller {
    // Renders the public landing page of the application
    public function index() {
        // If the user is already authenticated, redirect them directly to the dashboard
        if (Session::has('user_id')) {
            $this->redirect('/dashboard');
        }
        
        $settingModel = new Setting();
        $settings = $settingModel->getKeyValuePairs();
        
        $this->view('home/index', [
            'title' => $settings['system_name'] ?? 'Smart Campus Biometrics | Contactless Verification Portal',
            'settings' => $settings
        ]);
    }
}

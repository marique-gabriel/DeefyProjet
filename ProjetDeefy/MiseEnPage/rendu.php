<?php
use iutnc\deefy\repository\DeefyRepository;

class Rendu {
    
    public function __construct() {
        // Constructeur vide
    }
    
    /**
     * Affiche le footer personnalisé en bas de page
     */
    public function footer(): void {
        $currentYear = date('Y');
        
        echo <<<HTML
            <footer style="
                padding: 25px;
                border-radius: 12px;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                margin: 40px 10px 10px 10px;
                max-width: 100%;
                font-size: 16px;
                text-align: center;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            ">
                <div style="margin-bottom: 10px;">
                    <strong>Deefy - Mini-Projet S3</strong>
                </div>
                <div style="font-size: 14px; opacity: 0.9;">
                    © {$currentYear} - Développé pour le module Développement Web
                </div>
                <div style="margin-top: 15px; font-size: 13px; opacity: 0.8;">
                    Projet réalisé avec PHP, PDO et Composer
                </div>
            </footer>
HTML;
    }
}
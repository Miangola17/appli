<?php

namespace app\utils;

/**
 * EmpruntHelper - Fonctions utilitaires pour les emprunts
 * 
 * Contient les regles metier reutilises dans toute l'application
 */
class EmpruntHelper
{
    /**
     * Verifie si un emprunt est en retard
     * 
     * Regle : statut = 'en_cours' AND date_retour_prevue < date('now')
     * 
     * @param array $emprunt Les donnees de l'emprunt
     * @return bool
     */
    public static function estEnRetard(array $emprunt): bool
    {
        return $emprunt['statut'] === 'en_cours' && 
               $emprunt['date_retour_prevue'] < date('Y-m-d');
    }

    /**
     * Retourne la clause SQL pour filtrer les emprunts en retard
     * 
     * @return string
     */
    public static function sqlEnRetard(): string
    {
        return "statut = 'en_cours' AND date_retour_prevue < date('now')";
    }

    /**
     * Retourne la clause SQL pour filtrer les emprunts en cours (non rendus)
     * 
     * @return string
     */
    public static function sqlEnCours(): string
    {
        return "statut = 'en_cours'";
    }

    /**
     * Retourne la clause SQL pour filtrer les emprunts rendus
     * 
     * @return string
     */
    public static function sqlRendus(): string
    {
        return "statut = 'rendu'";
    }

    /**
     * Calcule le nombre de jours de retard
     * 
     * @param array $emprunt Les donnees de l'emprunt
     * @return int Nombre de jours de retard (0 si pas en retard)
     */
    public static function joursRetard(array $emprunt): int
    {
        if (!self::estEnRetard($emprunt)) {
            return 0;
        }
        
        $dateRetour = new \DateTime($emprunt['date_retour_prevue']);
        $aujourdHui = new \DateTime();
        $diff = $dateRetour->diff($aujourdHui);
        
        return (int)$diff->days;
    }

    /**
     * Formate la date de retour prevue
     * 
     * @param string $date La date au format Y-m-d
     * @return string La date formatee (ex: 07/12/2026)
     */
    public static function formatDate(string $date): string
    {
        $d = new \DateTime($date);
        return $d->format('d/m/Y');
    }
}

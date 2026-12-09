<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotCompromisedPassword;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PasswordStrength;

/**
 * Politique de mot de passe conforme aux recommandations CNIL :
 * 12 caractères minimum avec 4 types de caractères différents
 * (https://www.cnil.fr/fr/mots-de-passe-recommandations-pour-maitriser-sa-securite).
 *
 * Réutilisée par l'inscription, la réinitialisation et le changement
 * de mot de passe d'un utilisateur connecté.
 */
final class PasswordPolicy
{
    /**
     * @return list<Constraint>
     */
    public static function constraints(): array
    {
        return [
            new NotBlank(['message' => 'Veuillez saisir un mot de passe.']),
            new Length([
                'min' => 12,
                'minMessage' => 'Votre mot de passe doit contenir au moins {{ limit }} caractères.',
                'max' => 4096,
            ]),
            new PasswordStrength([
                'minScore' => PasswordStrength::STRENGTH_STRONG,
                'message' => 'Votre mot de passe est trop faible : utilisez au moins 12 caractères de 4 types différents (majuscules, minuscules, chiffres, caractères spéciaux).',
            ]),
            new NotCompromisedPassword(['message' => 'Ce mot de passe apparaît dans des fuites de données publiques, veuillez en choisir un autre.']),
        ];
    }

    private function __construct()
    {
    }
}

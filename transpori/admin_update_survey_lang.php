<?php
// C:\xampp\htdocs\PFA\transpori\admin_update_survey_lang.php
require_once 'dashuser/database.php';

echo "Démarrage de la mise à jour des traductions du sondage...\n<br>";

// Map of Old English Text -> New French Text
// IMPORTANT: This mapping must challenge existing DB values. 
// If specific strings don't match, they won't be updated.
$translations = [
    // Survey Title & Description
    'surveys' => [
        [
            'old_title' => 'TRANSPORI - Public Transport Safety Report',
            'new_title' => 'TRANSPORI - Rapport de Sécurité des Transports Publics',
            'old_desc' => 'Help make Tunisian public transport safer, cleaner, and more respectful. Your experience matters.',
            'new_desc' => 'Aidez-nous à rendre les transports publics tunisiens plus sûrs, plus propres et plus respectueux. Votre expérience compte.'
        ]
    ],
    // Questions
    'questions' => [
        'Full Name' => 'Nom Complet',
        'Email Address' => 'Adresse Email',
        'Phone Number (optional)' => 'Numéro de Téléphone (optionnel)',
        'Age Group' => 'Tranche d\'Âge',
        'City/Region' => 'Ville/Région',
        'How often do you use public transport?' => 'À quelle fréquence utilisez-vous les transports en commun ?',
        'Primary mode of transport used' => 'Mode de transport principal utilisé',
        'Date of experience' => 'Date de l\'expérience',
        'Time of day' => 'Moment de la journée',
        'Transport line/route number' => 'Numéro de ligne/trajet',
        'Starting station/location' => 'Station de départ/lieu',
        'Destination station/location' => 'Station de destination/lieu',
        'Positive experiences (Select all that apply)' => 'Expériences positives (Sélectionnez tout ce qui s\'applique)',
        'Issues encountered (Select all that apply)' => 'Problèmes rencontrés (Sélectionnez tout ce qui s\'applique)',
        'If you selected "Other," please specify' => 'Si "Autre", veuillez préciser',
        'Describe what happened in detail' => 'Décrivez ce qui s\'est passé en détail',
        'How did this experience make you feel?' => 'Comment cette expérience vous a-t-elle fait sentir ?',
        'Did you take any action?' => 'Avez-vous entrepris une action ?',
        'If "Other," please specify (Action)' => 'Si "Autre", veuillez préciser (Action)',
        'What would make you feel safer using public transport?' => 'Qu\'est-ce qui vous ferait sentir plus en sécurité ?',
        'Suggestions for improvement' => 'Suggestions d\'amélioration',
        'May we contact you for follow-up information?' => 'Pouvons-nous vous contacter pour un suivi ?',
        'Would you like to join our community newsletter?' => 'Souhaitez-vous rejoindre notre newsletter ?',
        'Interested in volunteering for transport safety initiatives?' => 'Intéressé par le bénévolat pour la sécurité des transports ?',
        'Upload photo/video (optional)' => 'Télécharger photo/vidéo (optionnel)',
        'I confirm the information is accurate and I consent to Privacy Policy' => 'Je confirme que les informations sont exactes et j\'accepte la politique de confidentialité'
    ],
    // Options that need translation (CSV strings) - Simple replace map
    'options_map' => [
        'Under 18,18–25,26–40,41–60,60+' => '-18,18–25,26–40,41–60,60+',
        'Daily,Weekly,Occasionally,Rarely' => 'Quotidiennement,Hebdomadairement,Occasionnellement,Rarement',
        'Bus,Metro,Train,Light Rail,Taxi/Bus,Other' => 'Bus,Métro,Train,TGM,Taxi/Louage,Autre',
        'Morning,Afternoon,Evening,Night' => 'Matin,Après-midi,Soir,Nuit',
        'Clean vehicle/station,Helpful staff/driver,Courteous passengers,On-time service,Safe environment,Other positive' => 'Véhicule/Station propre,Personnel/Chauffeur serviable,Passagers courtois,Service à l\'heure,Environnement sûr,Autre positif',
        'Harassment / Unwanted attention,Theft / Attempted theft,Vandalism / Damage to property,Poor cleanliness,Overcrowding,Discrimination,Aggressive behavior,Safety concerns,Other issue' => 'Harcèlement / Attention indésirable,Vol / Tentative de vol,Vandalisme / Dommages matériels,Manque de propreté,Surpeuplement,Discrimination,Comportement agressif,Problèmes de sécurité,Autre problème',
        'Paragraph' => 'Paragraphe',
        'Reported to driver/staff,Called authorities,Spoke up personally,Did nothing,Other' => 'Signalé au chauffeur/personnel,Appelé les autorités,Intervenu personnellement,Rien fait,Autre',
        'Yes,No' => 'Oui,Non',
        'I Agree' => 'J\'accepte'
    ]
];

try {
    $conn->beginTransaction();

    // 1. Update Surveys
    $stmt = $conn->prepare("UPDATE surveys SET title = ?, description = ? WHERE title = ?");
    foreach ($translations['surveys'] as $s) {
        $stmt->execute([$s['new_title'], $s['new_desc'], $s['old_title']]);
        if ($stmt->rowCount() > 0) echo "Titre du sondage mis à jour.<br>\n";
    }

    // 2. Update Question Texts AND Options
    $q_stmt = $conn->prepare("UPDATE survey_questions SET question_text = ? WHERE question_text = ?");
    $opt_stmt = $conn->prepare("UPDATE survey_questions SET options = ? WHERE options = ?");
    
    // Update Question Texts
    $updated_q = 0;
    foreach ($translations['questions'] as $eng => $fr) {
        $q_stmt->execute([$fr, $eng]);
        $updated_q += $q_stmt->rowCount();
    }
    echo "$updated_q questions mises à jour.<br>\n";

    // Update Options
    $updated_opt = 0;
    foreach ($translations['options_map'] as $eng_opt => $fr_opt) {
        // We use LIKE to matching or exact match? Exact match is safer if strings are exact.
        // Assuming setup_survey.php used exact strings.
        $opt_stmt->execute([$fr_opt, $eng_opt]);
        $updated_opt += $opt_stmt->rowCount();
    }
    echo "$updated_opt options mises à jour.<br>\n";

    $conn->commit();
    echo "<br><strong style='color:green'>Succès ! La base de données du sondage a été traduite en Français.</strong>";

} catch (Exception $e) {
    $conn->rollBack();
    echo "<br><strong style='color:red'>Erreur : " . $e->getMessage() . "</strong>";
}
?>

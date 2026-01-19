<?php
// C:\xampp\htdocs\PFA\transpori\setup_survey.php
require_once 'dashuser/database.php';

try {
    echo "Mise à jour du système de sondage avec le rapport de sécurité...\n";

    // 1. Clear existing questions for the default survey to avoid duplicates during setup
    $conn->exec("DELETE FROM survey_questions");
    $conn->exec("DELETE FROM surveys");
    $conn->exec("ALTER TABLE survey_questions AUTO_INCREMENT = 1");
    $conn->exec("ALTER TABLE surveys AUTO_INCREMENT = 1");

    // 2. Create the main Safety Report survey
    $conn->exec("INSERT INTO surveys (title, description) VALUES (
        'TRANSPORI - Rapport de Sécurité des Transports Publics', 
        'Aidez-nous à rendre les transports publics tunisiens plus sûrs, plus propres et plus respectueux. Votre expérience compte.'
    )");
    $survey_id = $conn->lastInsertId();

    // 3. Insert All Specialized Questions
    $questions = [
        // Your Information
        ['Nom Complet', 'text', '', 0, 1],
        ['Adresse Email', 'text', '', 0, 2],
        ['Numéro de Téléphone (optionnel)', 'text', '', 0, 3],
        ['Tranche d\'Âge', 'radio', '-18,18–25,26–40,41–60,60+', 1, 4],
        ['Ville/Région', 'text', '', 1, 5],
        ['À quelle fréquence utilisez-vous les transports en commun ?', 'radio', 'Quotidiennement,Hebdomadairement,Occasionnellement,Rarement', 1, 6],
        
        // About Your Journey
        ['Mode de transport principal utilisé', 'checkbox', 'Bus,Métro,Train,TGM,Taxi/Louage,Autre', 1, 7],
        ['Date de l\'expérience', 'text', 'Date Picker Hint', 1, 8], // We'll handle date type in UI
        ['Moment de la journée', 'radio', 'Matin,Après-midi,Soir,Nuit', 1, 9],
        ['Numéro de ligne/trajet', 'text', '', 0, 10],
        ['Station de départ/lieu', 'text', '', 1, 11],
        ['Station de destination/lieu', 'text', '', 1, 12],
        
        // What Happened?
        ['Expériences positives (Sélectionnez tout ce qui s\'applique)', 'checkbox', 'Véhicule/Station propre,Personnel/Chauffeur serviable,Passagers courtois,Service à l\'heure,Environnement sûr,Autre positif', 0, 13],
        ['Problèmes rencontrés (Sélectionnez tout ce qui s\'applique)', 'checkbox', 'Harcèlement / Attention indésirable,Vol / Tentative de vol,Vandalisme / Dommages matériels,Manque de propreté,Surpeuplement,Discrimination,Comportement agressif,Problèmes de sécurité,Autre problème', 0, 14],
        ['Si "Autre", veuillez préciser', 'text', '', 0, 15],
        
        // Tell Us More
        ['Décrivez ce qui s\'est passé en détail', 'text', 'Paragraphe', 1, 16],
        ['Comment cette expérience vous a-t-elle fait sentir ?', 'text', 'Paragraphe', 1, 17],
        ['Avez-vous entrepris une action ?', 'radio', 'Signalé au chauffeur/personnel,Appelé les autorités,Intervenu personnellement,Rien fait,Autre', 1, 18],
        ['Si "Autre", veuillez préciser (Action)', 'text', '', 0, 19],
        
        // Your Suggestions
        ['Qu\'est-ce qui vous ferait sentir plus en sécurité ?', 'text', 'Paragraphe', 1, 20],
        ['Suggestions d\'amélioration', 'text', 'Paragraphe', 1, 21],
        
        // Follow-Up & Community
        ['Pouvons-nous vous contacter pour un suivi ?', 'radio', 'Oui,Non', 1, 22],
        ['Souhaitez-vous rejoindre notre newsletter ?', 'radio', 'Oui,Non', 1, 23],
        ['Intéressé par le bénévolat pour la sécurité des transports ?', 'radio', 'Oui,Non', 1, 24],
        
        // Final
        ['Télécharger photo/vidéo (optionnel)', 'text', 'File Upload Hint', 0, 25],
        ['Je confirme que les informations sont exactes et j\'accepte la politique de confidentialité', 'checkbox', 'J\'accepte', 1, 26]
    ];

    $stmt = $conn->prepare("INSERT INTO survey_questions (survey_id, question_text, question_type, options, is_required, order_priority) VALUES (?, ?, ?, ?, ?, ?)");
    
    foreach ($questions as $q) {
        $stmt->execute([$survey_id, $q[0], $q[1], $q[2], $q[3], $q[4]]);
    }

    echo "Configuration détaillée du rapport de sécurité terminée avec succès.\n";

} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage() . "\n";
}
?>

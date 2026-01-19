<aside class="sidebar" id="sidebar">
    <a href="/PFA/transpori/home/transpori.php" class="sidebar-logo">
        <img src="/PFA/transpori/images/transporii.png" 
             alt="Transpori Logo" 
             class="logo-img"
             onmouseover="this.src='/PFA/transpori/images/tp.png'"
             onmouseout="this.src='/PFA/transpori/images/transporii.png'"
             style="height: 40px; width: auto; object-fit: contain; transition: all 0.3s ease; margin-bottom: 10px;">
        <span class="block text-xs text-text-secondary">Panneau de Contrôle Administrateur</span>
    </a>
    
    <nav class="sidebar-nav flex-grow">
        
        <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" data-page="dashboard">
            <i class="fas fa-chart-line w-5"></i> Tableau de Bord
        </a>

        <!-- System Management -->
        <div class="sidebar-section-title">Gestion Système</div>
        <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" data-page="users">
            <i class="fas fa-users-cog w-5"></i> Gestion des Utilisateurs
        </a>
        <a href="system_admin.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'system_admin.php' ? 'active' : ''; ?>" data-page="system-admin">
            <i class="fas fa-cogs w-5"></i> Administration Système
        </a>
        
        <!-- Content & Moderation -->
        <div class="sidebar-section-title">Contenu & Modération</div>
        <a href="moderation.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'moderation.php' ? 'active' : ''; ?>" data-page="moderation">
            <i class="fas fa-th-list w-5"></i> Modération de Contenu
        </a>
        <a href="content_creation.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'content_creation.php' ? 'active' : ''; ?>" data-page="content-creation">
            <i class="fas fa-pen-fancy w-5"></i> Création d'Articles
        </a>
        <a href="categories.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>" data-page="categories">
            <i class="fas fa-tags w-5"></i> Gestion des Catégories
        </a>

        <!-- Public Services -->
        <div class="sidebar-section-title">Services Publics</div>
        <a href="emergency_contacts.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'emergency_contacts.php' ? 'active' : ''; ?>" data-page="emergency-contacts">
            <i class="fas fa-headset w-5"></i> Contacts d'Urgence
        </a>
        <a href="events.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'events.php' ? 'active' : ''; ?>" data-page="events">
            <i class="fas fa-calendar-alt w-5"></i> Gestion des Événements
        </a>

        <!-- Community Feedback -->
        <div class="sidebar-section-title">Retours Communauté</div>
        <a href="survey_editor.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'survey_editor.php' ? 'active' : ''; ?>" data-page="survey-editor">
            <i class="fas fa-edit w-5"></i> Gestion des Sondages
        </a>
        <a href="survey_results.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'survey_results.php' ? 'active' : ''; ?>" data-page="survey-results">
            <i class="fas fa-poll w-5"></i> Résultats des Sondages
        </a>

        <!-- Analytics -->
        <div class="sidebar-section-title">Analytique</div>
        <a href="stats.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'stats.php' ? 'active' : ''; ?>" data-page="stats">
            <i class="fas fa-chart-bar w-5"></i> Statistiques & Analytique
        </a>
        
    </nav>
    
    <!-- Logout Button -->
    <div class="mt-auto pt-4 border-t border-white/10">
        <a href="../dashuser/logout.php" class="sidebar-nav-item text-red-400 hover:text-red-300">
            <i class="fas fa-sign-out-alt w-5"></i> Déconnexion
        </a>
    </div>
</aside>

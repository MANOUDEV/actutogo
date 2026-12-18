
<footer class="site-footer">

    <!-- NEWSLETTER ET IDENTITE -->
    <div class="footer-main">
        <div class="container">

            <div class="row g-4 g-lg-5">

                <!-- LOGO ET PRESENTATION -->
                <div class="col-lg-4 col-md-6">

                    <a href="/" class="footer-logo">
                        <img src="/assets/images/logo-togoactu.png"alt="Togoactu">
                    </a>

                    <p class="footer-description">
                        Votre source d'information de référence.
                        Retrouvez toute l'actualité du Togo,
                        de l'Afrique et du monde en temps réel.
                    </p>

                    <div class="footer-socials">
                        <a href="#" aria-label="Facebook">
                            <i class="bi bi-facebook"></i>
                        </a>
                        <a href="#" aria-label="Instagram">
                            <i class="bi bi-instagram"></i>
                        </a>
                        <a href="#" aria-label="YouTube">
                            <i class="bi bi-youtube"></i>
                        </a>
                        <a href="#" aria-label="X">
                            <i class="bi bi-twitter-x"></i>
                        </a>
                        <a href="#" aria-label="WhatsApp">
                            <i class="bi bi-whatsapp"></i>
                        </a>
                    </div>
                    <newsletter></newsletter>
                </div>

                <category-populars></category-populars>

                <!-- LIENS UTILES -->
                <div class="col-lg-2 col-md-6 col-6">

                    <h5 class="footer-title">
                        Liens utiles
                    </h5>

                    <ul class="footer-links">
                        <li><a href="#">À propos</a></li>
                        <li><a href="#">Notre équipe</a></li>
                        <li><a href="#">Contact</a></li>
                        <li><a href="#">Publicité</a></li>
                        <li><a href="#">Confidentialité</a></li>
                        <li><a href="#">Mentions légales</a></li>
                        <li><a href="#">Conditions d'utilisation</a></li>
                    </ul>

                </div>

                <!-- ARTICLES POPULAIRES -->
                <div class="col-lg-4 col-md-6">
                    <articles-populars></articles-populars>
                </div>

            </div>

            <!-- TAGS POPULAIRES -->
           <tags-populars></tags-populars>

        </div>
    </div>

   <div class="footer-partners">
        <div class="container">
            <div class="footer-partners-content">
                <div class="footer-partners-intro">
                    <h5>Ensemble, faisons circuler l'information</h5>
                    <p>
                        Découvrez également nos plateformes partenaires
                        pour rester informé de toute l'actualité.
                    </p>
                </div>

                <div class="partner-list">
                    <a href="https://www.togoactualite.com"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="partner-item">
                        <img src="/assets/images/logo-togoactualite.png"
                            alt="Logo Togo Actualité">
                    </a>

                    <a href="https://www.news228.com"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="partner-item">
                        <img src="/assets/images/logo-news228.png"
                            alt="Logo News 228">
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

</div>

<!-- COPYRIGHT -->
<div class="footer-bottom">

    <div class="container">

        <div class="row align-items-center gy-2">

            <div class="col-md-6 text-center text-md-start">
                <p>
                    © {{ date('Y') }} Togoactu.
                    Tous droits réservés.
                </p>
            </div>

            <div class="col-md-6 text-center text-md-end">
                <p>
                    L'information au cœur de votre quotidien.
                </p>
            </div>

        </div>

    </div>

</div>

</footer>
@push('styles')
<link  rel="stylesheet" type="text/css" href="/assets/css/includes/footer.css">
@endpush

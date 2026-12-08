<?php
require_once __DIR__ . '/../includes/database-functions.php';

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
}

// Site settings (cached per request, so this adds no extra queries when header.php already loaded it)
$siteData     = getSiteSettingsData();
require_once __DIR__ . '/../includes/visitor-counter.php';
$footVisTotal = visitorTotal($GLOBALS['pdo'] ?? null);   // null until the tables exist
$siteSettings = $siteData['settings'];
$siteEmails   = $siteData['emails'];
$siteHotlines = $siteData['hotlines'];
$siteSocial   = $siteData['social_links'];

// Labels fall back to the original text
$footHotLabel   = trim($siteSettings['header_hotline_label'] ?? '') ?: 'Hot Line';
$footMailLabel  = trim($siteSettings['header_email_label'] ?? '') ?: 'E-mail Address';
$footLocLabel   = trim($siteSettings['header_location_label'] ?? '') ?: 'Our Location';
$footAboutLabel = trim($siteSettings['footer_about_label'] ?? '') ?: 'ABOUT US';
$footContLabel  = trim($siteSettings['footer_contact_label'] ?? '') ?: 'QUICK CONTACT';
$footVisLabel   = trim($siteSettings['footer_visitor_label'] ?? '') ?: 'Visitors Count';

// Values
$footLocValue   = trim($siteSettings['header_location_value'] ?? '');
$footAboutText  = trim($siteSettings['footer_about_value'] ?? '');
$footContText   = trim($siteSettings['footer_contact_value'] ?? '');
$footVisImage   = trim($siteSettings['footer_visitor_image'] ?? '');
?>
<div class="pbmit-footer-overlay">

  <div class="pbmit-footer-overlay-inner">

    <div class="container">

      <div class="row">

        <div class="pbmit-footer-overlay-left col-xl-3 col-md-12"></div>

        <div class="pbmit-footer-overlay-right col-xl-9 col-md-12">

          <div class="pbmit-footer-contact-info">

            <div class="pbmit-footer-contact-info-inner d-flex align-items-center">

              <i class="pbmit-industrey-icon pbmit-base-icon-time-call"></i>

             <div class="pbmit-footer-contact-info-wrap">
                <span class="pbmit-label pbmit-label-2"><?= e($footHotLabel) ?></span>
                <?php foreach ($siteHotlines as $i => $line): ?>
                  <?= $i > 0 ? '<br>' : '' ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $line['value'])) ?>"><?= e($line['value']) ?></a>
                <?php endforeach; ?>
              </div>

            </div>

          </div>

          <div class="pbmit-footer-contact-info">

            <div class="pbmit-footer-contact-info-inner d-flex align-items-center">

              <i class="pbmit-industrey-icon pbmit-base-icon-email"></i>
              <div class="pbmit-footer-contact-info-wrap">
                <span class="pbmit-label pbmit-label-2"><?= e($footMailLabel) ?></span>
                <?php foreach ($siteEmails as $i => $mail): ?>
                  <?= $i > 0 ? '<br>' : '' ?><a href="mailto:<?= e($mail['value']) ?>"><?= e($mail['value']) ?></a>
                <?php endforeach; ?>
              </div>

            </div>

          </div>

          <div class="pbmit-footer-contact-info">

            <div class="pbmit-footer-contact-info-inner d-flex align-items-center">

              <i class="pbmit-industrey-icon pbmit-base-icon-send"></i>

            <div class="pbmit-footer-contact-info-wrap">
            <span class="pbmit-label pbmit-label-2"><?= e($footLocLabel) ?></span>
            <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= urlencode($footLocValue) ?>"
              target="_blank" rel="noopener"><?= nl2br(e($footLocValue)) ?></a>
          </div>

            </div>

          </div>

        </div>

      </div>

    </div>

  </div>

</div>



<footer class="footer site-footer">

  <div class="pbmit-footer-widget-area">

    <div class="container">

      <div class="row">

        <div class="pbmit-footer-widget-col-1 col-md-6 col-lg-3">

          <aside class="widget widget-last">

            <div class="textwidget">

              <form>

                <div class="form-fields">

                  <div class="pbmit-footer-newsletter">

                    <img src="images/fo-logo.jpeg" class="img-fluid" alt="">



                    <br>



                    <br>





                    <!-- <i aria-hidden="true" class="pbmit-industrey-icon pbmit-base-icon-mailbox"></i> -->

                    <!-- <h4 class="mt-2">EXCIPIENTS </h4>

                    <span></span>

                    <h4 class="mt-2">



                      <center>PAR</center>

                    </h4>

                    <h4 class="mt-2">EEXCELLENCE</h4> -->

                    <!-- <div class="pbmit-footer-newsletter-form">

                      <label>Email address</label>

                      <input type="email" class="form-control" name="EMAIL" placeholder="Email address" required="" />

                      <button type="submit" value="Sign up"><span>Subscribe</span></button>

                    </div> -->



                    <p style="margin-bottom:-27px;font-weight:bold;    font-size: 32px;">EXCIPIENTS</p>

                    <p style="margin-bottom:-27px;font-weight:bold;    font-size: 32px; ">PAR</p>

                    <p style="margin-bottom:-27px;font-weight:bold;    font-size: 32px;">EXCELLENCE</p>

                  </div>

                </div>

              </form>

            </div>

          </aside>

        </div>

        <div class="pbmit-footer-widget-col-2 col-md-6 col-lg-3">

          <div class="widget">

            <h2 class="widget-title"><?= e($footAboutLabel) ?></h2>

            <div class="textwidget">

              <p>

                <?= e($footAboutText) ?><br />

                <a class="btn-arrow" href="contact-us.php"><span> Get a quote</span></a>

              </p>

            </div>

          </div>

        </div>

        <div class="pbmit-footer-widget-col-3 col-md-12 col-lg-3">

          <div class="widget">

            <h2 class="widget-title">QUICK lINKS</h2>

            <ul class="pbmit-rpw-list">

              <li><a href="about-us.php">About Us</a></li>

              <li><a href="all-products.php">Products</a></li>

              <!-- <li><a href="mission_vision.php">Vision/Value</a></li> -->

              <li><a href="career.php">Career</a></li>

              <li><a href="contact-us.php">Contact Us</a></li>

            </ul>

          </div>

        </div>

        <div class="pbmit-footer-widget-col-4 col-md-6 col-lg-3">

          <div class="widget">

            <h2 class="widget-title"><?= e($footContLabel) ?></h2>

            <div class="textwidget">

             <?php if ($footLocValue !== ''): ?>
                <p>
                    <a
                      href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($footLocValue) ?>"
                      target="_blank"
                      rel="noopener"
                      title="<?= e($footLocValue) ?>">
                        <?= nl2br(e($footLocValue)) ?>
                    </a>
                </p>
            <?php endif; ?>

              <?php if ($footContText !== ''): ?>
              <p>

                <?= e($footContText) ?>

              </p>
              <?php endif; ?>

           <?php if (!empty($siteHotlines)): ?>
            <h3 class="footer-phone">
                <?php foreach ($siteHotlines as $i => $line): ?>
                    <?= $i > 0 ? '<br>' : '' ?>
                    <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $line['value'])) ?>">
                        <?= e($line['value']) ?>
                    </a>
                <?php endforeach; ?>
            </h3>
        <?php endif; ?>

                <?php if ($footVisTotal !== null): ?>
              <span><?= e($footVisLabel) ?></span><br>
              <strong class="footer-visitors" style="font-size:28px;letter-spacing:1px;overflow-wrap:anywhere;"><?= number_format($footVisTotal) ?></strong>

              <?php elseif ($footVisImage !== ''): ?>
              <span><?= e($footVisLabel) ?></span><br>
              <a href="#"><img src="<?= e($footVisImage) ?>" alt="<?= e($footVisLabel) ?>"></a>
              <?php endif; ?>
            </div>

          </div>

        </div>

      </div>

    </div>

  </div>

  <!-- Start of CuterCounter Code -->



<!-- End of CuterCounter Code -->

  <div class="pbmit-footer-bottom">

    <div class="container">

      <div class="pbmit-footer-text-inner">

        <div class="row d-flex align-items-center">

          <div class="pbmit-footer-copyright-box pbmit-footer-copyright-box-1 col-md-6 col-lg-5">

            <div class="menu-quick-links-container">

              <!--  <ul id="pbmit-footer-menu" class="pbmit-footer-menu">

                      <li class="menu-item menu-item-type-custom">

                     <a href="contact-us.html">Find Us</a>

                      </li>

                      <li class="menu-item menu-item-type-custom">

                        <a href="contact-us.html">Terms of Payment</a>

                      </li>

                      <li class="menu-item menu-item-type-custom">

                        <a href="contact-us.html">Stats Element</a>

                      </li>

                    </ul> -->

              Copyright &copy; <?php echo date("Y"); ?> <a href="index.php">Anmol Chemicals Private Limited </a>, All

              Rights Reserved.

            </div>

          </div>

          <div class="pbmit-footer-copyright-box pbmit-footer-copyright-box-2 col-md-6 col-lg-3">

            <img class="img-fluid" src="images/footer-logo.webp" alt="" />

          </div>

          <div class="pbmit-footer-copyright-box pbmit-footer-copyright-text col-md-12 col-lg-4">

            <!-- <ul class="pbmit-social-links">

                    <li class="pbmit-social-li pbmit-social-facebook">

                      <a href="https://www.facebook.com/anmolchemicalsgroup" target="_blank">

                        <span><i class="pbmit-base-icon-facebook-squared s-color"></i></span>

                      </a>

                    </li>

                    <li class="pbmit-social-li pbmit-social-twitter">

                      <a href="https://twitter.com/anmolchemical" target="_blank">

                        <span><i class="pbmit-base-icon-twitter s-color"></i></span>

                      </a>

                    </li>

                    <li class="pbmit-social-li pbmit-social-instagram">

                      <a href="https://www.instagram.com/anmolchemicalsgroup/" target="_blank">

                        <span><i class="pbmit-base-icon-instagram s-color"></i></span>

                      </a>

                    </li>

                    <li class="pbmit-social-li pbmit-social-youtube">

                      <a href="#" target="_blank">

                        <span style="color:#fff;"><i class="pbmit-base-icon-youtube-play "></i></span>

                      </a>

                    </li>

                  </ul> -->

            <ul>

              <?php foreach ($siteSocial as $social): ?>
              <li><a href="<?= e($social['url']) ?>" target="_blank" rel="noopener"<?= trim((string) $social['label']) !== '' ? ' title="' . e($social['label']) . '"' : '' ?>>

                  <span><i class="<?= e($social['icon']) ?>" aria-hidden="true"></i></span>

                </a></li>
              <?php endforeach; ?>

            </ul>

          </div>

        </div>

      </div>

    </div>

  </div>

</footer>
<script>
  (function () {
    // one request per browser session; the server ignores bots and repeat visits
    window.addEventListener('load', function () {
      try {
        var key = 'vc_' + new Date().toDateString();
        if (sessionStorage.getItem(key)) return;
        sessionStorage.setItem(key, '1');
      } catch (e) {}

      fetch('visit.php', { method: 'POST', credentials: 'same-origin', keepalive: true });
    });
  })();
</script>
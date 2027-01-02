<?php

declare(strict_types=1);

namespace App\Invoice\Helpers;

use App\Invoice\Setting\SettingRepository as SR;
use App\Infrastructure\Persistence\Inv\Inv;
use App\Infrastructure\Persistence\Quote\Quote;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Files\FileHelper;
use Yiisoft\Translator\TranslatorInterface as Translator;

/**
 * \Mpdf\Output\Destination::INLINE, or "I"
 * send the file inline to the browser. The plug-in is used if available.
 * The name given by $filename is used when one selects the Save as option on the link generating the PDF.
 *
 * \Mpdf\Output\Destination::DOWNLOAD, or "D"
 * send to the browser and force a file download with the name given by $filename.
 *
 * \Mpdf\Output\Destination::FILE, or "F"
 * save to a local file with the name given by $filename (may include a path).
 *
 * \Mpdf\Output\Destination::STRING_RETURN, or "S"
 * return the document as a string. $filename is ignored.
 *
 * Yiisoft\Files\FileHelper::ensuredirectory static function ensures that folders exist and are writeable using the 0775 permission
 */

class MpdfHelper
{
    /**
     * Blank default mode
     */
    public const string MODE_BLANK = '';
    /**
     * Core fonts mode
     */
    public const string MODE_CORE = 'c';
    /**
     * Unicode UTF-8 encoded mode
     */
    public const string MODE_UTF8 = 'UTF-8';
    /**
     * Asian fonts mode
     */
    public const string MODE_ASIAN = '+aCJK';
    /**
     * A3 page size format
     */
    public const string FORMAT_A3 = 'A3';
    /**
     * A4 page size format
     */
    public const string FORMAT_A4 = 'A4';
    /**
     * Letter page size format
     */
    public const string FORMAT_LETTER = 'Letter';
    /**
     * Legal page size format
     */
    public const string FORMAT_LEGAL = 'Legal';
    /**
     * Folio page size format
     */
    public const string FORMAT_FOLIO = 'Folio';
    /**
     * Ledger page size format
     */
    public const string FORMAT_LEDGER = 'Ledger-L';
    /**
     * Tabloid page size format
     */
    public const string FORMAT_TABLOID = 'Tabloid';
    /**
     * Portrait orientation
     */
    public const string ORIENT_PORTRAIT = 'P';
    /**
     * Landscape orientation
     */
    public const string ORIENT_LANDSCAPE = 'L';
    /**
     * File output sent to browser inline
     */
    public const string DEST_BROWSER = 'I';
    /**
     * File output sent for direct download
     */
    public const string DEST_DOWNLOAD = 'D';
    /**
     * File output sent to a file
     */
    public const string DEST_FILE = 'F';
    /**
     * File output sent as a string
     */
    public const string DEST_STRING = 'S';
    /**
     * @var string
     */
    public string $mode = self::MODE_BLANK;

    /**
     * @var string
     */
    public string $format = self::FORMAT_A4;
    /**
     * @var int
     */
    public int $defaultFontSize = 0;
    /**
     * @var string
     */
    public string $defaultFont = '';
    /**
     * @var float
     */
    public float $marginLeft = 15;
    /**
     * @var float
     */
    public float $marginRight = 15;
    /**
     * @var float
     */
    public float $marginTop = 16;
    /**
     * @var float
     */
    public float $marginBottom = 16;
    /**
     * @var float
     */
    public float $marginHeader = 9;
    /**
     * @var float
     */
    public float $marginFooter = 9;
    /**
     * @var string
     */
    public string $orientation = self::ORIENT_PORTRAIT;

    /**
     * @var array
     */
    public array $options = [
        'autoScriptToLang' => true,
        'ignore_invalid_utf8' => true,
        'tabSpaces' => 4,
    ];

    public function __construct(private readonly Translator $translator)
    {
    }

    /**
     * @param string $html
     * @param string $filename
     * @param bool $stream
     * @param SR $sR
     * @param PdfCreateContext $ctx
     * @return string
     */
    public function pdfCreate(
        string $html,
        string $filename,
        bool $stream,
        SR $sR,
        PdfCreateContext $ctx,
    ): string {
        $sR->loadSettings();
        $aliases = $this->ensureUploadsFolderExists($sR);
        // The title is also printed in the header of every page, so it is only the file name: it used to be the
        // archive file's absolute path whenever archiving was on, which put the server's folder layout on every
        // customer PDF.
        $title = $filename . '.pdf';
        $start_mpdf = $this->initializePdf($sR, $title, $ctx);
        $css = $this->getCssFile($aliases);
        $mpdf = $this->writeHtmlToPdf($css, $html, $start_mpdf);
        $output = '';
        if ($stream) {
            // send the file inline to the browser. The plug-in is used if available.
            $mpdf->Output($filename . '.pdf', self::DEST_BROWSER);
            $output = 'streamed_not_saved';
        }
        if ($sR->getSetting('pdf_archive_inv') === '1') {
            // Written once. An isInvoice() step used to write the same file a second time first.
            $archivePath = $this->archivePath($aliases, $sR, $filename);
            $mpdf->Output($archivePath, self::DEST_FILE);
            $output = $archivePath;
        }
        return $output;
    }

    /**
     * Writes the PDF to $path and streams nothing, for the console (the email
     * of a run sheet). Not archived, so no copy is left in the uploads folder.
     */
    public function pdfToFile(
        string $html,
        string $title,
        SR $sR,
        string $path,
    ): void {
        $sR->loadSettings();
        $aliases = $this->ensureUploadsFolderExists($sR);
        $ctx = new PdfCreateContext('', null, null, false, false, [], null);
        $mpdf = $this->writeHtmlToPdf(
            $this->getCssFile($aliases),
            $html,
            $this->initializePdf($sR, $title . '.pdf', $ctx),
        );
        $mpdf->Output($path, self::DEST_FILE);
    }

    /**
     * Inside the archive folder, as the download, Telegram and archived-files lookups all expect. The folder
     * constant has no trailing separator, so the file name used to be glued onto it
     * (Uploads/Archive2026-11-21_x.pdf) and landed in Uploads/ instead.
     */
    private function archivePath(Aliases $aliases, SR $sR, string $filename): string
    {
        return rtrim($aliases->get('@uploads'), '\\/')
            . $sR::getUploadsArchiveholderRelativeUrl()
            . DIRECTORY_SEPARATOR
            . date('Y-m-d') . '_' . $filename . '.pdf';
    }

    private function ensureTmpFolderExists(): Aliases
    {
        // Define aliases for paths
        $aliases = new Aliases([
            '@invoice' => dirname(__DIR__), // Root directory for the invoice
            '@tmp' => dirname(__DIR__)
            . DIRECTORY_SEPARATOR
            . 'Tmp'
            . DIRECTORY_SEPARATOR, // Directory for temporary files
        ]);

        // Define the Tmp directory path
        $tmpFolder = $aliases->get('@tmp');

        // Check if the Tmp directory exists, if not, create it
        if (!(is_dir($tmpFolder) || is_link($tmpFolder))) {
            FileHelper::ensureDirectory($tmpFolder, 0o775); // Ensure the Tmp directory is created with the correct permissions
        }

        return $aliases;
    }

    private function ensureUploadsFolderExists(SR $sR): Aliases
    {
        $aliases = new Aliases(['@invoice' => dirname(__DIR__),
            '@uploads' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Uploads' . DIRECTORY_SEPARATOR]);

        // Invoice/Uploads/Archive
        $folder = $aliases->get('@uploads') . $sR::getUploadsArchiveholderRelativeUrl();
        // Check if the archive folder is available
        if (!(is_dir($folder) || is_link($folder))) {
            FileHelper::ensureDirectory($folder, 0o775);
        }
        return $aliases;
    }

    /**
     * @param SR $sR
     * @param string $title
     * @param PdfCreateContext $ctx
     * @return \Mpdf\Mpdf
     */
    private function initializePdf(SR $sR, string $title, PdfCreateContext $ctx): \Mpdf\Mpdf
    {
        $optionsArray = $this->options();
        $mpdf = new \Mpdf\Mpdf($optionsArray);
        // mPDF configuration
        $mpdf->SetDirectionality('ltr');
        $mpdf->useAdobeCJK = $sR->getSetting('mpdf_cjk') === '1';
        $mpdf->autoScriptToLang = $sR->getSetting('mpdf_auto_script_to_lang') === '1';
        $mpdf->autoVietnamese = $sR->getSetting('mpdf_auto_vietnamese') === '1';
        $mpdf->allow_charset_conversion = $sR->getSetting('mpdf_allow_charset_conversion') !== '0';
        $mpdf->autoArabic = $sR->getSetting('mpdf_auto_arabic') === '1';
        $mpdf->autoLangToFont = $sR->getSetting('mpdf_auto_language_to_font') === '1';
        $mpdf->SetTitle($title);
        $mpdf->showImageErrors = $sR->getSetting('mpdf_show_image_errors') === '1';

        // Include zugferd if enabled
        if ($ctx->zugferd_invoice === true && null !== $ctx->inv_amount && null !== $ctx->iiaR) {
            $this->declareZugferd($mpdf, $sR, $ctx, new ZugFerdHelper($sR, $ctx->iiaR, $ctx->inv_amount, $this->translator));
        }

        $content = $title . ': ' . date($this->translator->translate('date_format'));
        $mpdf->SetHTMLHeader('<div style="text-align: right; font-size: 8px; font-weight: lighter;">' . $content . '</div>');

        // Set the footer if is invoice and if set in settings
        if (!empty($sR->getSetting('pdf_invoice_footer'))) {
            $mpdf->setAutoBottomMargin = 'stretch';
            $mpdf->SetHTMLFooter('<div id="footer">' . $sR->getSetting('pdf_invoice_footer') . '</div>');
        }

        // Watermark
        if (!empty($sR->getSetting('pdf_watermark'))) {
            $mpdf->showWatermarkText = true;
            $mpdf->showWatermarkImage = true;
        }

        if ((($ctx->quote_or_invoice instanceof Quote) || ($ctx->quote_or_invoice instanceof Inv))
            && null !== $ctx->quote_or_invoice->getClient()?->getClientLanguage()
            && $ctx->quote_or_invoice->getClient()?->getClientLanguage() === 'Arabic') {
            $mpdf->SetDirectionality('rtl');
        }
        // Set a password if set for the voucher
        $password = $this->password($ctx);
        if (null !== $password) {
            $mpdf->SetProtection(['copy', 'print'], $password, $password);
        }
        return $mpdf;
    }

    /**
     * ZUGFeRD: PDF/A-3 where allowed, with the XML attached.
     */
    private function declareZugferd(\Mpdf\Mpdf $mpdf, SR $sR, PdfCreateContext $ctx, ZugFerdHelper $z): void
    {
        //https://mpdf.github.io/reference/mpdf-variables/useadobecjk.html
        // A zugferd invoice must have fully embedded fonts => $mpdf->useAdobeCJK = false
        $mpdf->useAdobeCJK = false;

        $mpdf->PDFX = false;

        // ZUGFeRD is PDF/A-3: mPDF writes the XMP packet that carries the ZUGFeRD declaration only in PDF/A
        // or PDF/X mode, so with PDFA false (as it was) zugferdRdf() never reached the file.
        // https://mpdf.github.io/what-else-can-i-do/pdf-a1-b-compliance.html
        // PDF/A forbids encryption and transparency (mPDF throws when it draws a watermark in PDF/A mode), so an
        // invoice that really has a password, or is watermarked (pdf_watermark), keeps that and the attached XML
        // but is not declared PDF/A.
        $mpdf->PDFA = null === $this->password($ctx) && empty($sR->getSetting('pdf_watermark'));
        $mpdf->PDFAversion = '3-B';
        $mpdf->PDFAauto = true;
        $mpdf->SetAdditionalXmpRdf($z->zugferdRdf());
        $mpdf->SetAssociatedFiles($ctx->associated_files);
    }

    /**
     * The password to protect the PDF with, or null for none. An empty string means "no password" throughout the
     * code (a new invoice's password is '', and reports and run sheets pass ''), but only null was treated that
     * way, so every such PDF was encrypted with an empty password.
     */
    private function password(PdfCreateContext $ctx): ?string
    {
        return $ctx->password === null || $ctx->password === '' ? null : $ctx->password;
    }

    /**
     * @return false|string
     */
    private function getCssFile(Aliases $aliases): string|false
    {
        $templates = file_get_contents($aliases->get('@invoice/Asset/invoice/css/templates.css'));
        $custom    = file_get_contents($aliases->get('@invoice/Asset/core/css/custom-pdf.css'));
        if ($templates === false || $custom === false) {
            return false;
        }
        return $templates . "\n" . $custom;
    }

    /**
     * @param false|string $css
     * @param string $html
     * @param \Mpdf\Mpdf $mpdf
     * @return \Mpdf\Mpdf
     */
    private function writeHtmlToPdf(string|false $css, string $html, \Mpdf\Mpdf $mpdf): \Mpdf\Mpdf
    {
        if (is_string($css)) {
            $mpdf->writeHtml($css, 1);
        }
        $mpdf->WriteHTML($html, 2);
        return $mpdf;
    }

    private function options(): array
    {
        $aliases = $this->ensureTmpFolderExists();

        $this->options['mode'] = $this->mode;
        $this->options['format'] = $this->format;
        $this->options['default_font_size'] = $this->defaultFontSize;
        $this->options['default_font'] = $this->defaultFont;
        $this->options['margin_left'] = $this->marginLeft;
        $this->options['margin_right'] = $this->marginRight;
        $this->options['margin_top'] = $this->marginTop;
        $this->options['margin_bottom'] = $this->marginBottom;
        $this->options['margin_header'] = $this->marginHeader;
        $this->options['margin_footer'] = $this->marginFooter;
        $this->options['orientation'] = $this->orientation;
        $this->options['tempDir'] = $aliases->get('@tmp');
        return $this->options;
    }
}

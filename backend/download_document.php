<?php
require_once __DIR__ . '/utils.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Method not allowed';
    exit;
}

$articleText = isset($_POST['article_text']) ? (string)$_POST['article_text'] : '';
$format = isset($_POST['format']) ? strtolower((string)$_POST['format']) : 'docx';

$articleText = str_replace("\r\n", "\n", $articleText);
$articleText = str_replace("\r", "\n", $articleText);
$articleText = trim($articleText);

if ($articleText === '') {
    http_response_code(400);
    echo 'Tidak ada konten untuk diunduh.';
    exit;
}

if ($format !== 'docx') {
    http_response_code(400);
    echo 'Format belum didukung. Gunakan DOCX.';
    exit;
}

function xml_escape($str) {
    return htmlspecialchars($str, ENT_XML1 | ENT_COMPAT, 'UTF-8');
}

function build_document_xml($text) {
    $paragraphs = preg_split('/\n\s*\n/', $text);
    $xmlParas = [];
    foreach ($paragraphs as $para) {
        $lines = explode("\n", trim($para));
        $escaped = xml_escape(implode("\n", $lines));
        $escaped = str_replace("\n", "</w:t><w:br/><w:t>", $escaped);
        $xmlParas[] = "<w:p><w:r><w:t xml:space=\"preserve\">{$escaped}</w:t></w:r></w:p>";
    }

    $body = implode('', $xmlParas);
    return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>
    $body
    <w:sectPr>
      <w:pgSz w:w="11906" w:h="16838"/>
      <w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="708" w:footer="708" w:gutter="0"/>
    </w:sectPr>
  </w:body>
</w:document>
XML;
}

function build_content_types_xml() {
    return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>
XML;
}

function build_rels_xml() {
    return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML;
}

$tmp = tempnam(sys_get_temp_dir(), 'docx_');
if (!class_exists('ZipArchive')) {
    http_response_code(500);
    echo 'Server tidak mendukung ZipArchive; DOCX tidak dapat dibuat.';
    exit;
}

$zip = new ZipArchive();
if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
    http_response_code(500);
    echo 'Gagal membuat dokumen.';
    exit;
}

$zip->addFromString('[Content_Types].xml', build_content_types_xml());
$zip->addFromString('_rels/.rels', build_rels_xml());
$zip->addFromString('word/document.xml', build_document_xml($articleText));
$zip->close();

$filename = 'artikel_hasil_generate.docx';
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($tmp));
header('X-Content-Type-Options: nosniff');
readfile($tmp);
@unlink($tmp);
exit;
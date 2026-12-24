<?php

return [
    'max_pdf_pages' => (int) env('CURRICULUM_MAX_PDF_PAGES', 100),
    'max_docx_xml_bytes' => (int) env('CURRICULUM_MAX_DOCX_XML_BYTES', 5 * 1024 * 1024),
    'max_docx_uncompressed_bytes' => (int) env('CURRICULUM_MAX_DOCX_UNCOMPRESSED_BYTES', 50 * 1024 * 1024),
];

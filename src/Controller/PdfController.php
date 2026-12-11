<?php

namespace App\Controller;

use Sensiolabs\GotenbergBundle\GotenbergPdfInterface;
use App\Form\ConvertDocumentType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PdfController extends AbstractController
{
    #[Route('/pdf/invoice', name: 'app_pdf_invoice')]
    public function invoice(GotenbergPdfInterface $gotenberg): Response
    {
        return $gotenberg->html()
            ->content('pdf/invoice.html.twig', [
                'invoice_number' => 'FACT-2026-001',
                'invoice_date' => new \DateTime(),
                'customer' => [
                    'name' => 'Acme Corp',
                    'address' => '42 rue de la Paix, 75002 Paris',
                    'email' => 'contact@acme.fr',
                ],
                'items' => [
                    ['name' => 'Prestation de développement', 'qty' => 5, 'unit_price' => 600.00],
                    ['name' => 'Hébergement annuel', 'qty' => 1, 'unit_price' => 240.00],
                    ['name' => 'Maintenance mensuelle', 'qty' => 3, 'unit_price' => 150.00],
                ],
            ])
            ->generate()
            ->stream()
        ;
    }

    #[Route('/pdf/office', name: 'app_pdf_office')]
    public function office(Request $request, GotenbergPdfInterface $gotenberg): Response
    {
        $form = $this->createForm(ConvertDocumentType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $upload */
            $upload = $form->get('document')->getData();
            $extension = strtolower($upload->getClientOriginalExtension());

            // LibreOffice (via Gotenberg) accepte bien plus de formats ; liste
            // volontairement resserrée pour un usage de démonstration.
            $allowed = ['docx', 'doc', 'odt', 'rtf', 'txt', 'xlsx', 'xls', 'pptx', 'ppt', 'csv', 'html'];
            if (!\in_array($extension, $allowed, true)) {
                $form->get('document')->addError(new FormError(sprintf(
                    'Le format « .%s » n\'est pas pris en charge.',
                    $extension ?: '?',
                )));
            } else {
                $tempDir = sys_get_temp_dir().'/conventio_pdf_'.uniqid();
                mkdir($tempDir);
                $upload->move($tempDir, $upload->getClientOriginalName());

                try {
                    return $gotenberg->office()
                        ->files($tempDir.'/'.$upload->getClientOriginalName())
                        ->fileName(pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME))
                        ->generate()
                        ->stream()
                    ;
                } finally {
                    @unlink($tempDir.'/'.$upload->getClientOriginalName());
                    @rmdir($tempDir);
                }
            }
        }

        return $this->render('pdf/office.html.twig', [
            'form' => $form,
        ]);
    }
}

<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

class ConvertDocumentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('document', FileType::class, [
                'label' => 'Document à convertir',
                'help' => 'Formats acceptés : .docx, .doc, .odt, .rtf, .txt, .xlsx, .pptx, .csv…',
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez choisir un fichier.']),
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Convertir en PDF',
            ])
        ;
    }
}

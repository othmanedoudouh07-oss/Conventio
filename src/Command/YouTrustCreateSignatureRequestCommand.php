<?php

namespace App\Command;

use App\Service\YouTrustService;
use App\Service\YouTrustSignatureRequestDto;
use App\Service\YouTrustDocumentDto;
use App\Service\YouTrustSignerDto;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Commande CLI pour créer une Signature Request complète avec YouTrust.
 * 
 * Cette commande permet de créer une Signature Request complète avec:
 * - Un document à signer
 * - Jusqu'à 3 signataires
 * - Activation automatique
 */
class YouTrustCreateSignatureRequestCommand extends Command
{
    public function __construct(
        private YouTrustService $youTrustService
    ) {
        parent::__construct('app:yroutrust:create-signature-request');
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Crée une Signature Request complète avec YouTrust')
            ->addArgument('document', InputArgument::REQUIRED, 'Chemin vers le document PDF à signer')
            ->addOption('name', null, InputOption::VALUE_OPTIONAL, 'Nom de la Signature Request', 'Convention de stage')
            ->addOption('external-id', null, InputOption::VALUE_OPTIONAL, 'ID externe pour la Signature Request')
            ->addOption('custom-name', null, InputOption::VALUE_OPTIONAL, 'Nom personnalisé de l\'expéditeur', 'Lycée Gabriel Fauré')
            ->addOption('subject', null, InputOption::VALUE_OPTIONAL, 'Sujet de l\'email de demande', 'Convention de stage à signer')
            ->addOption('body', null, InputOption::VALUE_OPTIONAL, 'Corps de l\'email de demande', 'Merci de signer cette convention de stage.')
            ->addOption('reminder-subject', null, InputOption::VALUE_OPTIONAL, 'Sujet de l\'email de rappel')
            ->addOption('reminder-body', null, InputOption::VALUE_OPTIONAL, 'Corps de l\'email de rappel')
            ->addOption('signer1', null, InputOption::VALUE_REQUIRED, 'Signataire 1 au format "Prénom,Nom,email,phone"')
            ->addOption('signer2', null, InputOption::VALUE_OPTIONAL, 'Signataire 2 au format "Prénom,Nom,email,phone"')
            ->addOption('signer3', null, InputOption::VALUE_OPTIONAL, 'Signataire 3 au format "Prénom,Nom,email,phone"')
            ->addOption('no-activate', null, InputOption::VALUE_NONE, 'Ne pas activer la Signature Request après création')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Mode test: affiche la configuration sans envoyer');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $documentPath = $input->getArgument('document');
        
        if (!file_exists($documentPath)) {
            $io->error("Le fichier {$documentPath} n'existe pas.");
            return Command::FAILURE;
        }

        // Vérification des signataires
        $signers = [];
        
        if ($input->getOption('signer1')) {
            $signers[] = $this->parseSigner($input->getOption('signer1'));
        }
        
        if ($input->getOption('signer2')) {
            $signers[] = $this->parseSigner($input->getOption('signer2'));
        }
        
        if ($input->getOption('signer3')) {
            $signers[] = $this->parseSigner($input->getOption('signer3'));
        }

        if (empty($signers)) {
            $io->error('Vous devez spécifier au moins un signataire avec --signer1');
            return Command::FAILURE;
        }

        // Configuration de la Signature Request
        $signatureRequestOverrides = [
            'name' => $input->getOption('name'),
            'external_id' => $input->getOption('external-id'),
            'custom_name' => $input->getOption('custom-name'),
            'request_subject' => $input->getOption('subject'),
            'request_body' => $input->getOption('body'),
            'reminder_subject' => $input->getOption('reminder-subject') ?? '[Rappel]: Convention de stage à signer',
            'reminder_body' => $input->getOption('reminder-body') ?? 'Vous n\'avez pas eu le temps de signer?',
        ];

        // Mode dry-run
        if ($input->getOption('dry-run')) {
            $io->title('YouTrust - Mode test (dry-run)');
            $io->section('Configuration');
            $io->writeln('Document: ' . $documentPath);
            $io->writeln('Nom: ' . $signatureRequestOverrides['name']);
            $io->writeln('Sujet: ' . $signatureRequestOverrides['request_subject']);
            $io->writeln('');
            $io->writeln('Signataires:');
            foreach ($signers as $i => $signer) {
                $io->writeln(sprintf('  %d. %s %s (%s)', $i + 1, $signer['first_name'], $signer['last_name'], $signer['email']));
            }
            
            return Command::SUCCESS;
        }

        try {
            $io->title('YouTrust - Création de Signature Request');
            $io->text('Initialisation...');
            
            // Création de la Signature Request complète
            $result = $this->youTrustService->createCompleteSignatureRequest(
                $signatureRequestOverrides,
                $documentPath,
                [],
                $signers
            );

            $io->success('Signature Request créée avec succès!');
            
            // Affichage des résultats
            $io->section('Résumé');
            $io->writeln(sprintf('ID Signature Request: <info>%s</info>', $result['signature_request_id']));
            $io->writeln(sprintf('ID Document: <info>%s</info>', $result['document_id']));
            
            $io->writeln('');
            $io->writeln('Signataires ajoutés:');
            foreach ($result['signers'] as $i => $signerInfo) {
                $signerData = $signerInfo['signer_data'];
                $io->writeln(sprintf('  %d. <info>%s %s</info> (%s) - ID: %s',
                    $i + 1,
                    $signerData['info']['first_name'],
                    $signerData['info']['last_name'],
                    $signerData['info']['email'],
                    $signerInfo['signer_id']
                ));
            }

            // Activation si demandée
            if (!$input->getOption('no-activate')) {
                $io->text('Activation de la Signature Request...');
                $this->youTrustService->activateSignatureRequest($result['signature_request_id']);
                $io->success('Signature Request activée! Les signataires vont recevoir les emails.');
            } else {
                $io->note('La Signature Request n\'a pas été activée. Vous devez l\'activer manuellement pour envoyer les emails.');
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Une erreur est survenue: ' . $e->getMessage());
            $io->writeln('');
            $io->text('Détails: ' . $e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Parse une chaîne de signataire au format "Prénom,Nom,email,phone".
     * 
     * @param string $signerString
     * @return array
     */
    private function parseSigner(string $signerString): array
    {
        $parts = explode(',', $signerString);
        
        $signer = [
            'info' => [
                'first_name' => trim($parts[0] ?? ''),
                'last_name' => trim($parts[1] ?? ''),
                'email' => trim($parts[2] ?? ''),
                'locale' => 'fr',
            ],
            'signature_level' => 'electronic_signature',
            'delivery_mode' => 'email',
            'signature_authentication_mode' => 'otp_sms',
        ];

        if (isset($parts[3]) && !empty(trim($parts[3]))) {
            $signer['info']['phone_number'] = trim($parts[3]);
        }

        return $signer;
    }
}

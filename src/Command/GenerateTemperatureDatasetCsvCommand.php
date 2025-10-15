<?php

namespace App\Command;

use DateTime;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
	name: 'app:generate-temperature-dataset-csv',
	description: 'Generates 2 CSV files (original and mina-formatted) in assets/data/mina with identical temperature data and timestamps.'
)]
class GenerateTemperatureDatasetCsvCommand extends Command
{
	protected function configure(): void
	{
		$this
			->addArgument('entries', InputArgument::REQUIRED, 'Number of entries (temperature-time pairs) to generate')
			->addArgument('interval', InputArgument::REQUIRED, 'Interval length in minutes');
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$io = new SymfonyStyle($input, $output);

		$entries = (int) $input->getArgument('entries');
		$interval = (int) $input->getArgument('interval');
		if ($entries <= 0 || $interval <= 0) {
			$io->error('Both the number of entries and the interval length (in minutes) must be positive integers.');
			return Command::FAILURE;
		}

		$projectDir = dirname(__DIR__, 2);
		$targetDir = $projectDir . '/assets/data/mina';
		if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
			$io->error("Cannot create directory: $targetDir");
			return Command::FAILURE;
		}

		$timestamp = (new DateTime())->format('Y_m_d_H_i_s');
		$baseName = sprintf('temperature_readings_%d_%dmin_%s.csv', $entries, $interval, $timestamp);

		$originalFile = $targetDir . '/' . $baseName;
		$minaFile = $targetDir . '/mina_' . $baseName;

		$file1 = fopen($originalFile, 'w');
		$file2 = fopen($minaFile, 'w');

		if (!$file1 || !$file2) {
			$io->error("Failed to open or create one or both files.");
			return Command::FAILURE;
		}

		fputcsv($file1, ['DateTime', 'Temperature']);
		fputcsv($file2, ['timestamp', 'temperature', 'unit']);

		$dateTime = new DateTime();
		for ($i = 0; $i < $entries; $i++) {
			$temperature = mt_rand(150, 300) / 10; // 15-30 degrees

			// Original format
			fputcsv($file1, [
				$dateTime->format('Y-m-d H:i:s'),
				$temperature
			]);

			// Mina format
			fputcsv($file2, [
				$dateTime->format('d/m/Y G:i'),
				$temperature,
				'celsius'
			]);

			$dateTime->modify("+{$interval} minutes");
		}

		fclose($file1);
		fclose($file2);
		$io->success([
			'CSV files generated successfully in assets/data/mina/:',
			"• Original format → $originalFile",
			"• Mina format     → $minaFile",
			'',
			'Both files share identical timestamps and temperatures.'
		]);

		return Command::SUCCESS;
	}
}

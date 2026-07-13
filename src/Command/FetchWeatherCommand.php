<?php

namespace App\Command;

use App\Entity\WeatherData;
use App\Service\WeatherHttpClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:fetch-weather',
    description: 'Fetches the current weather and saves it to the database',
)]
class FetchWeatherCommand extends Command
{
    private WeatherHttpClient $weatherHttpClient;
    private EntityManagerInterface $entityManager;

    public function __construct(WeatherHttpClient $weatherHttpClient, EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->weatherHttpClient = $weatherHttpClient;
        $this->entityManager = $entityManager;
    }

    protected function configure(): void
    {
        $this->addArgument('city', InputArgument::REQUIRED, 'The name of the city')
             ->addOption('loop', null, InputOption::VALUE_NONE, 'Run in continuous loop every minute');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $city = $input->getArgument('city');
        $loop = $input->getOption('loop');

        if ($loop) {
            $io->title(sprintf('Starting continuous monitoring for: %s (Ctrl+C to exit)', ucfirst($city)));
            while (true) {
                $this->saveWeatherData($city, $io);
                sleep(60);
            }
        } else {
            $io->title(sprintf('Querying and recording weather for: %s', ucfirst($city)));
            return $this->saveWeatherData($city, $io);
        }

        return Command::SUCCESS;
    }

    private function saveWeatherData(string $city, SymfonyStyle $io): int
    {
        try {
            $data = $this->weatherHttpClient->fetchWeather($city);

            $weatherData = new WeatherData();
            $weatherData->setCity($data['location']['name']);
            $weatherData->setTemperature((float)$data['current']['temp_c']);
            $weatherData->setHumidity((int)$data['current']['humidity']);
            $weatherData->setWeatherCondition($data['current']['condition']['text']);
            $weatherData->setCreatedAt(new \DateTimeImmutable());

            $this->entityManager->persist($weatherData);
            $this->entityManager->flush();

            $io->writeln(sprintf('[%s] Data saved for %s: %s°C', date('H:i:s'), $weatherData->getCity(), $weatherData->getTemperature()));
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Error: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}


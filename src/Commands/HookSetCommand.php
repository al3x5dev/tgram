<?php

namespace Mk4U\TGram\Commands;

use Mk4U\TGram\Commands\Traits\ConfigHandler;
use Mk4U\TGram\Commands\Traits\Io;
use Mk4U\TGram\Config;
use Mk4U\TGram\Core\Actions\Traits\MethodsHandler;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Hook set command class
 */
final class HookSetCommand extends Command
{
    use Io, ConfigHandler;
    use MethodsHandler;

    public function configure(): void
    {
        $this
            ->setName('hook:set')
            ->setDescription('Sets the webhook for the Telegram bot.')
            ->setHelp(
                'This command allows you to set the webhook URL for your Telegram bot. '
                    . 'Make sure that the URL is publicly accessible and configured to receive '
                    . 'HTTPS requests. You can use the --url option to specify the desired URL.'
            )
            ->addArgument('url', InputArgument::OPTIONAL, 'The URL to which Telegram will send updates.');
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->prepare($input, $output);

        //Revisar si config.php existe
        $this->runInstall();

        $url =  !is_null($input->getArgument('url'))
            ? $input->getArgument('url')
            : $this->style->ask(
                'What is the URL for sending updates?',
                null,
                function ($url): string {
                    return (empty($url)) ? '' : $url;
                }
            );

        //Verificar si es una url valida
        if (
            (filter_var($url, FILTER_VALIDATE_URL)
                &&
                parse_url($url, PHP_URL_SCHEME) === 'https'
            ) === false
        ) {
            throw new \InvalidArgumentException("The URL you provided is not valid. Please check and try again.");
        }

        try {
            $data = $this->setWebhook(
                $url,
                drop_pending_updates: true,
                secret_token: Config::secretToken()
            );
        } catch (\Throwable $th) {
            $this->style->error('Could not reach api.telegram.org: ' . $th->getMessage());
            return Command::FAILURE;
        }

        if (!$data) {
            $this->style->error('Error: the webhook could not be configured.');
            return Command::FAILURE;
        }

        $this->style->success('Webhook was set');
        return Command::SUCCESS;
    }
}

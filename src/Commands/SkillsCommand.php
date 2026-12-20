<?php

namespace Mk4U\TGram\Commands;

use Mk4U\TGram\Commands\Traits\Io;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Installs the TGram AI skills into the consuming project.
 */
final class SkillsCommand extends Command
{
    use Io;

    /** Agent directories that discover SKILL.md files. */
    private const TARGETS = [
        '.claude/skills',
        '.codex/skills',
    ];

    private const START_MARKER = '<!-- tgram:skills:start -->';
    private const END_MARKER = '<!-- tgram:skills:end -->';

    public function configure(): void
    {
        $this
            ->setName('skills')
            ->setDescription('Install TGram skills for AI coding agents')
            ->addOption(
                'force',
                null,
                InputOption::VALUE_NONE,
                'Overwrite existing skill files'
            );
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->prepare($input, $output);

        $source = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.skills';
        if (!is_dir($source)) {
            $this->style->error("Skills directory not found: $source");
            return Command::FAILURE;
        }

        $force = (bool) $input->getOption('force');
        $installed = 0;
        $kept = 0;

        foreach (glob($source . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [] as $skillDir) {
            $skill = basename($skillDir);
            $file = $skillDir . DIRECTORY_SEPARATOR . 'SKILL.md';

            if (!is_file($file)) {
                continue;
            }

            foreach (self::TARGETS as $target) {
                $dir = getcwd() . DIRECTORY_SEPARATOR . $target . DIRECTORY_SEPARATOR . $skill;
                $destination = $dir . DIRECTORY_SEPARATOR . 'SKILL.md';

                if (is_file($destination) && !$force) {
                    $kept++;
                    continue;
                }

                if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                    throw new \RuntimeException("Directory '$dir' was not created");
                }

                writeContentToFile($destination, file_get_contents($file));
                $installed++;
                $output->writeln("<info>Installed</info> $target/$skill/SKILL.md");
            }
        }

        $this->documentSkills();

        $output->writeln(sprintf(
            '<info>Done.</info> %d installed, %d kept. Run with --force to overwrite.',
            $installed,
            $kept
        ));

        return Command::SUCCESS;
    }

    /**
     * Ensure agents reading AGENTS.md know the skills exist.
     */
    private function documentSkills(): void
    {
        $file = getcwd() . DIRECTORY_SEPARATOR . 'AGENTS.md';
        $section = implode(PHP_EOL, [
            self::START_MARKER,
            '## TGram AI skills',
            '',
            'TGram ships skills for coding agents. Read them before writing or reviewing bot code:',
            '',
            '- `.claude/skills/tgram/SKILL.md` — SDK patterns (entities, commands, callbacks, keyboards, conversations, middleware).',
            '- `.claude/skills/tgram-cli/SKILL.md` — CLI workflow (`install`, `register`, `hook:*`, `poll`).',
            '- `.codex/skills/` contains the same skills for Codex and other agents that read that directory.',
            '',
            'Refresh them with `php vendor/bin/tgram skills` (add `--force` to overwrite local edits).',
            self::END_MARKER,
        ]);

        if (!is_file($file)) {
            writeContentToFile($file, "# AGENTS.md\n\n" . $section . PHP_EOL);
            return;
        }

        $content = file_get_contents($file);
        $pattern = '/' . preg_quote(self::START_MARKER, '/') . '.*?' . preg_quote(self::END_MARKER, '/') . '/s';

        if (preg_match($pattern, $content)) {
            $content = preg_replace($pattern, $section, $content);
        } else {
            $content = rtrim($content) . PHP_EOL . PHP_EOL . $section . PHP_EOL;
        }

        writeContentToFile($file, $content);
    }
}

<?php

declare(strict_types=1);

/*
 * This file is part of SAC Event Tool Bundle.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license GPL-3.0-or-later
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/sac-event-tool-bundle
 */

namespace Markocupic\SacEventToolBundle\DependencyInjection;

use Markocupic\SacEventToolBundle\Feature\EventRegistrationReminder\Cron\EventRegistrationReminderCron;
use Markocupic\SacEventToolBundle\Messenger\Message\LowPriorityMessageInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class MarkocupicSacEventToolExtension extends Extension implements PrependExtensionInterface
{
    /**
     * Route the low priority messages of this bundle to the "contao_prio_low"
     * transport. Contao 6 no longer ships the LowPriorityMessageInterface of
     * Contao 5 and the AsMessage attribute requires Symfony 7.2+, so the routing
     * is configured here to support Contao 5.3 and Contao 6.
     */
    public function prepend(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('framework')) {
            return;
        }

        $container->prependExtensionConfig('framework', [
            'messenger' => [
                'routing' => [
                    LowPriorityMessageInterface::class => 'contao_prio_low',
                ],
            ],
        ]);
    }

    public function getAlias(): string
    {
        return Configuration::ROOT_KEY;
    }

    /**
     * @throws \Exception
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration((string) $container->getParameter('kernel.project_dir'));

        $config = $this->processConfiguration($configuration, $configs);

        $loader = new YamlFileLoader(
            $container,
            new FileLocator(__DIR__.'/../../config'),
        );

        $loader->load('security.yaml');
        $loader->load('services.yaml');

        // Friendly configuration
        $rootKey = $this->getAlias();

        $container->setParameter($rootKey.'.locale', $config['locale']);
        $container->setParameter($rootKey.'.section_name', $config['section_name']);
        $container->setParameter($rootKey.'.member_sync_credentials', $config['member_sync_credentials']);
        $container->setParameter($rootKey.'.mailer_transports', $config['mailer_transports']);
        $container->setParameter($rootKey.'.mailer_transports.system_admin', $config['mailer_transports']['system_admin']);
        $container->setParameter($rootKey.'.mailer_transports.event_admin', $config['mailer_transports']['event_admin']);
        $container->setParameter($rootKey.'.temp_dir', $config['temp_dir']);
        $container->setParameter($rootKey.'.avatar.female', $config['avatar']['female']);
        $container->setParameter($rootKey.'.avatar.male', $config['avatar']['male']);
        $container->setParameter($rootKey.'.avatar.other', $config['avatar']['other']);
        $container->setParameter($rootKey.'.user.backend.home_dir', $config['user']['backend']['home_dir']);
        $container->setParameter($rootKey.'.user.backend.reset_permissions_on_login', $config['user']['backend']['reset_permissions_on_login']);
        $container->setParameter($rootKey.'.user.backend.rescission_cause', $config['user']['backend']['rescission_cause']);
        $container->setParameter($rootKey.'.user.frontend.home_dir', $config['user']['frontend']['home_dir']);
        $container->setParameter($rootKey.'.user.frontend.avatar_dir', $config['user']['frontend']['avatar_dir']);
        $container->setParameter($rootKey.'.event.config.duration_info', $config['event']['config']['duration_info']);
        $container->setParameter($rootKey.'.event.config.avalanche_level', $config['event']['config']['avalanche_level']);
        $container->setParameter($rootKey.'.event.course.levels', $config['event']['course']['levels']);
        $container->setParameter($rootKey.'.event.course.booklet_cover_image', $config['event']['course']['booklet_cover_image']);
        $container->setParameter($rootKey.'.event.course.booklet_filename_pattern', $config['event']['course']['booklet_filename_pattern']);
        $container->setParameter($rootKey.'.event.course.fallback_image', $config['event']['course']['fallback_image']);
        $container->setParameter($rootKey.'.event.template.member_list', $config['event']['template']['member_list']);
        $container->setParameter($rootKey.'.event.template.tour_invoice', $config['event']['template']['tour_invoice']);
        $container->setParameter($rootKey.'.event.template.tour_rapport', $config['event']['template']['tour_rapport']);
        $container->setParameter($rootKey.'.event.template.course_confirmation', $config['event']['template']['course_confirmation']);
        $container->setParameter($rootKey.'.event.member_list_file_name_pattern', $config['event']['member_list_file_name_pattern']);
        $container->setParameter($rootKey.'.event.tour_invoice_file_name_pattern', $config['event']['tour_invoice_file_name_pattern']);
        $container->setParameter($rootKey.'.event.tour_rapport_file_name_pattern', $config['event']['tour_rapport_file_name_pattern']);
        $container->setParameter($rootKey.'.event.course_confirmation_file_name_pattern', $config['event']['course_confirmation_file_name_pattern']);
        $container->setParameter($rootKey.'.event.geo_link', $config['event']['geo_link']);
        $container->setParameter($rootKey.'.event.sac_route_portal_base_link', $config['event']['sac_route_portal_base_link']);
        $container->setParameter($rootKey.'.event_registration.config.car_seat_info', $config['event_registration']['config']['car_seat_info']);
        $container->setParameter($rootKey.'.event_registration.config.ticket_info', $config['event_registration']['config']['ticket_info']);
        $container->setParameter($rootKey.'.event_registration.config.email_accept_templ_path', $config['event_registration']['config']['email_accept_templ_path']);
        $container->setParameter($rootKey.'.event_registration.config.email_cancel_templ_path', $config['event_registration']['config']['email_cancel_templ_path']);
        $container->setParameter($rootKey.'.event_registration.config.email_refuse_templ_path', $config['event_registration']['config']['email_refuse_templ_path']);
        $container->setParameter($rootKey.'.event_registration.config.email_waitinglist_templ_path', $config['event_registration']['config']['email_waitinglist_templ_path']);
        $container->setParameter($rootKey.'.event_registration.config.email_accept_custom_templ_path', $config['event_registration']['config']['email_accept_custom_templ_path']);
        $container->setParameter($rootKey.'.event_registration.config.reg_start_time_offset', $config['event_registration']['config']['reg_start_time_offset']);

        // Features
        $container->setParameter($rootKey.'.feature.event_feedback.secret', $config['feature']['event_feedback']['secret']);
        $container->setParameter($rootKey.'.feature.event_feedback.delete_feedbacks_after', $config['feature']['event_feedback']['delete_feedbacks_after']);
        $container->setParameter($rootKey.'.feature.event_feedback.docx_template', $config['feature']['event_feedback']['docx_template']);
        $container->setParameter($rootKey.'.feature.event_feedback.configs', $config['feature']['event_feedback']['configs']);
        $container->setParameter($rootKey.'.feature.event_registration_reminder.disable', $config['feature']['event_registration_reminder']['disable']);
        $container->setParameter($rootKey.'.feature.event_registration_reminder.cron_schedule', $config['feature']['event_registration_reminder']['cron_schedule']);
        $container->setParameter($rootKey.'.feature.workshop_booklet.cache_ttl', $config['feature']['workshop_booklet']['cache_ttl']);
        $container->setParameter($rootKey.'.feature.event_pdf_export.typst_binary', $config['feature']['event_pdf_export']['typst_binary']);
        $container->setParameter($rootKey.'.feature.event_pdf_export.typst_jobs', $config['feature']['event_pdf_export']['typst_jobs']);
        $container->setParameter($rootKey.'.feature.event_pdf_export.logo', $config['feature']['event_pdf_export']['logo']);
        $container->setParameter($rootKey.'.feature.event_pdf_export.cache', $config['feature']['event_pdf_export']['cache']);
        $container->setParameter($rootKey.'.feature.event_pdf_export.cache_dir', $config['feature']['event_pdf_export']['cache_dir']);

        // The cron schedule of the event registration reminder is configurable (instead of #[AsCronJob])
        if ($container->hasDefinition(EventRegistrationReminderCron::class)) {
            $container
                ->getDefinition(EventRegistrationReminderCron::class)
                ->addTag('contao.cronjob', ['interval' => $config['feature']['event_registration_reminder']['cron_schedule']])
            ;
        }
    }
}

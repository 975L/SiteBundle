<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Form\Block;

use c975L\SiteBundle\Service\LinkTargetChoices;
use c975L\UiBundle\Form\Block\AbstractBlockType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// Single alphabetical "target" select of pages and routes, decoded by MenuExtension with "page:ID" / "route:NAME"
class MenuLinkType extends AbstractBlockType
{
    protected const string TRANSLATION_DOMAIN = 'site';

    // Who sees the link, read by MenuLink.html.twig as a marker class the stylesheet hides from the other half (see _menu.scss) - "all" first, so a link saved before the option existed lands on it
    public const array VISIBILITIES = ['all', 'guests', 'members'];

    public function __construct(private readonly LinkTargetChoices $linkTargetChoices)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $targetChoices = $this->linkTargetChoices->linkTargets();

        $builder
            ->add('target', ChoiceType::class, [
                'label' => 'label.menu_item_target',
                'required' => true,
                'placeholder' => 'label.choose_target',
                'choices' => $targetChoices,
                'choice_translation_domain' => false,
            ])
            // Overrides the automatic label, useful for an anchor whose section title is too long for a navbar
            ->add('label', TextType::class, [
                'label' => 'label.menu_link_label',
                'required' => false,
                'help' => 'help.menu_link_label',
            ])
            // Filled "primary" button for a single stand-out item such as "Contact"
            ->add('primary', CheckboxType::class, [
                'label' => 'label.menu_link_primary',
                'required' => false,
                'help' => 'help.menu_link_primary',
            ])
            // Bolds the label only (.menu-item--strong), lighter emphasis, combinable with "primary"
            ->add('strong', CheckboxType::class, [
                'label' => 'label.menu_link_strong',
                'required' => false,
                'help' => 'help.menu_link_strong',
            ])
            // A "Sign in" link for guests only, an account link for members only - hidden by a class on <body>, so the menu's cached html stays one and the same for everyone
            ->add('visibility', ChoiceType::class, [
                'label' => 'label.menu_link_visibility',
                'required' => true,
                'choices' => array_combine(
                    array_map(static fn (string $visibility): string => 'label.menu_link_visibility_' . $visibility, self::VISIBILITIES),
                    self::VISIBILITIES
                ),
                'empty_data' => 'all',
                'help' => 'help.menu_link_visibility',
            ])
            // Leaves the link out of the installed app (see _navbar.scss's .menu-item--web-only), whose bar is kept to what the app is for - a marker class too, the display mode being known to the browser alone
            ->add('hideInApp', CheckboxType::class, [
                'label' => 'label.menu_link_hide_in_app',
                'required' => false,
                'help' => 'help.menu_link_hide_in_app',
            ]);
    }
}

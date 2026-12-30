<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\SiteBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

// Unmapped, renders through its form theme block from the form data, kept inside the "Data" tab
class PageQrCodeType extends AbstractType
{
    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'c975l_page_qrcode';
    }

    // QR code language passed to the theme, since theme blocks get only the form, and language screens must point to their url
    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['content_locale'] = $options['content_locale'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'mapped' => false,
                'required' => false,
                // Null on the screen the page is written on, which is the url with no language in it
                'content_locale' => null,
            ])
            ->setAllowedTypes('content_locale', ['null', 'string']);
    }
}

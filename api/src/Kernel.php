<?php

namespace App;

use App\DependencyInjection\Compiler\RestrictRefreshTokenExtractorsCompilerPass;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new RestrictRefreshTokenExtractorsCompilerPass(),
            PassConfig::TYPE_BEFORE_OPTIMIZATION,
            -50 // must run after the gesdinet AddExtractorsToChainCompilerPass (priority 0)
        );
    }
}

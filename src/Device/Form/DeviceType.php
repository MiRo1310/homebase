<?php

namespace App\Device\Form;

use App\Entity\Device;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<Device>
 */
class DeviceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add("name", TextType::class, ['empty_data' => '', 'label' => "Name"])
            ->add("host", TextType::class, ['empty_data' => '', "label" => "Host"])
            ->add("port", IntegerType::class, ['empty_data' => '22'])
            ->add("username", TextType::class, ['empty_data' => '', "label" => "Benutzername"])
            ->add("active", CheckboxType::class, ["label" => "Aktiv"])
            ->add("upgradeAllowed", CheckboxType::class, ["label" => "Upgrade erlaubt"]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Device::class,
        ]);
    }
}

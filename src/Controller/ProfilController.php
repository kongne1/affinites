<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProfilController extends AbstractController
{
    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(ProfilRepository $repo): Response
    {
        return $this->render('profil/index.html.twig', [
            'profils' => $repo->findBy(['actif' => true], ['pseudo' => 'ASC']),
        ]);
    }
    
    #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(int $id, ProfilRepository $repo): Response
    {
        $profil = $repo->find($id);

        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        return $this->render('profil/show.html.twig', [
            'profil' => $profil,
        ]);
    }
}
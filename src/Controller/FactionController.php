<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\FactionRepository;
use App\Repository\UserRepository;
use Dom\Entity;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Faction;

final class FactionController extends AbstractController
{
    public function __construct(private FactionRepository $factionRepository, private UserRepository $userRepository) {}

    #[Route('/api/faction', name: 'app_faction_create', methods: ['POST'])]
    public function createFaction(Request $request, EntityManagerInterface $entityManager): Response
    {
        $data = json_decode($request->getContent(), true); 

        if (!$data) { 
            return $this->json(["status" => "error", "message" => "Invalid JSON data"]);
        }

        $UuidMinecraft = $request->headers->get('Authorization'); 
        if (!$UuidMinecraft) { 
            return $this->json(["status" => "error", "message" => "UuidMinecraft not provided"]); 
        } 

        $UuidMinecraft = substr($UuidMinecraft, 7); // Enleve le prefix 'Bearer '

        $user = $this->userRepository->findOneBy(['UuidMinecraft' => $UuidMinecraft]);
        
        if(!$user) {
            return $this->json([
                'status' => 'error',
                'message' => 'User not found',
            ]);
        }

        if($user->getCredits() < 1000) {
            return $this->json([
                'status' => 'error',
                'message' => 'Not enough credits',
            ]);
        } else {
            $user->setCredits($user->getCredits() - 1000);
            $this->userRepository->save($user, true);

            $entityManager->persist($user); 
            $entityManager->flush();

            $faction = new Faction();

            $faction->setNom($data['nom']);
            $faction->setDescription($data['description']);

            $entityManager->persist($faction);
            $entityManager->flush();

            return $this->json([
                'status' => 'ok',
                'message' => 'Faction created successfully',
                'result' => ['nom' => $faction->getNom(), 'description' => $faction->getDescription(), 'power' => $faction->getPower()]
            ]);
        }
    }

    #[Route('/api/factions', name: 'app_faction_list', methods: ['GET'])]
    public function listFactions(): Response
    {
        $listFactions = $this->factionRepository->findAll();

        if (!$listFactions) {
            return $this->json([
                'status' => 'error',
                'message' => 'No factions found',
            ]);
        } else {
            return $this->json([ 
                'status' => 'ok',
                'message' => 'Factions listed successfully',
                'result' => $listFactions
            ]);
        }
    }

    #[Route('/api/faction/join/{id}', name: 'app_faction_join', methods: ['POST'])]
    public function joinFaction(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $faction = $this->factionRepository->find($id);

        if (!$faction) {
            return $this->json([
                'status' => 'error',
                'message' => 'Faction not found',
            ]);
        }

        $UuidMinecraft = $request->headers->get('Authorization'); 
        if (!$UuidMinecraft) { 
            return $this->json(["status" => "error", "message" => "UuidMinecraft not provided"]); 
        } 
                
        $UuidMinecraft = substr($UuidMinecraft, 7); // Enleve le prefix 'Bearer '

        $user = $this->userRepository->findOneBy(['UuidMinecraft' => $UuidMinecraft]);
        
        if(!$user) {
            return $this->json([
                'status' => 'error',
                'message' => 'User not found',
            ]);
        }

        if($user->getIdFaction() !== null) {
            return $this->json([
                'status' => 'error',
                'message' => 'User already in a faction',
            ]);
        }

        $user->setIdFaction($id);
        $entityManager->persist($user);
        $entityManager->flush();

        return $this->json([
            'status' => 'ok',
            'message' => $user->getPseudoMinecraft() . ' joined faction successfully',
            'result' => [
                "nom" => $faction->getNom(),
                "description" => $faction->getDescription(),
                "power" => $faction->getPower()
            ]
        ]);
    }

    #[Route('/api/faction/{id}', name: 'app_faction_delete', methods: ['DELETE'])]
    public function deleteFaction(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $faction = $this->factionRepository->find($id);

        if (!$faction) {
            return $this->json([
                'status' => 'error',
                'message' => 'Faction not found',
            ]);
        }

        $UuidMinecraft = $request->headers->get('Authorization'); 
        if (!$UuidMinecraft) { 
            return $this->json(["status" => "error", "message" => "UuidMinecraft not provided"]); 
        } 

        $UuidMinecraft = substr($UuidMinecraft, 7); // Enleve le prefix 'Bearer '

        $user = $this->userRepository->findOneBy(['UuidMinecraft' => $UuidMinecraft]);
        
        if(!$user) {
            return $this->json([
                'status' => 'error',
                'message' => 'User not found',
            ]);
        } else if ($user->getIdFaction() !== $id) {
            return $this->json([
                'status' => 'error',
                'message' => 'User is not in this faction',
            ]);
        } else if ($faction->getRole() !== 'ROLE_ADMIN' && $faction->getRoleFaction() !== 'ROLE_CHEF') {
            return $this->json([
                'status' => 'error',
                'message' => 'Cannot delete faction with members',
            ]);
        }

        $entityManager->remove($faction);
        $entityManager->flush();

        return $this->json([
            'status' => 'ok',
            'message' => 'Faction deleted successfully',
        ]);
    }
}

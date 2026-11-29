<?php

//Classe dédiée aux utilisateurs

class User
{
    use IdTrait;
    private string $pseudo;
    private string $email;
    private string $password;
    private ?string $profilePicture = null;
    private ?string $createdAt = null;

    //Getter et setter du pseudo :
    public function getPseudo(): string
    {
        return $this->pseudo;
    }

    public function setPseudo(string $pseudo): void
    {
        $this->pseudo = $pseudo;
    }

    //Getter et setter de l'email :
    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    //Getter et setter du mot de passe :
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    //Getter et setter pour la photo de profil :
    public function getProfilePicture(): ?string
    {
        return $this->profilePicture;
    }

    public function setProfilePicture(?string $profilePicture): void
    {
        $this->profilePicture = $profilePicture;
    }

    //Getter et setter pour la date de création du compte utilisateur :
    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    Public function getMembershipDuration(): string
    {
        $registrationDate = new DateTime($this->createdAt);
        $today = new DateTime();

        $duration = $registrationDate->diff($today);

        if ($duration->y > 0) {
            return $duration->y . ' an' . ($duration->y > 1 ? 's' : '');
        }

        if ($duration->m > 0) {
            return $duration->m . ' mois';
        }

        return 'moins d\'un mois';
    }
}
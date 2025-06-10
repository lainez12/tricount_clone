CREATE DATABASE IF NOT EXISTS very_bad_split;
USE very_bad_split;

CREATE TABLE Utilisateurs (
                          idUtilisateur INT AUTO_INCREMENT,
                          loginUtilisateur VARCHAR(50) NOT NULL,
                          emailUtilisateur VARCHAR(255) NOT NULL,
                          mdpHacheUtilisateur VARCHAR(255) NOT NULL,
                          nomUtilisateur VARCHAR(50),
                          prenomUtilisateur VARCHAR(50),
                          codeSecret VARCHAR(6),
                          tokenReinitialisationMdp VARCHAR(150) NULL DEFAULT NULL,
                          PRIMARY KEY (idUtilisateur),
                          UNIQUE (loginUtilisateur),
                          UNIQUE (emailUtilisateur)
);

CREATE TABLE Evenements (
                           idEvenement INT AUTO_INCREMENT,
                           codeSecretEvenement VARCHAR(255),
                           titreEvenement VARCHAR(100),
                           dateEvenement DATE NOT NULL,
                           idProprietaire INT NOT NULL,
                           PRIMARY KEY (idEvenement),
                           FOREIGN KEY (idProprietaire) REFERENCES Utilisateurs(idUtilisateur) ON DELETE CASCADE 
);

CREATE TABLE Depenses (
                         idDepense INT AUTO_INCREMENT,
                         titreDepense VARCHAR(100),
                         montantDepense DECIMAL(10, 2) NOT NULL,
                         dateDepense DATE NOT NULL,
                         idPayeur INT NOT NULL,
                         idEvenement INT NOT NULL,
                         locationXY VARCHAR(100),
                         PRIMARY KEY (idDepense),
                         FOREIGN KEY (idPayeur) REFERENCES Utilisateurs(idUtilisateur) ON DELETE CASCADE,
                         FOREIGN KEY (idEvenement) REFERENCES Evenements(idEvenement) ON DELETE CASCADE 
);

CREATE TABLE ParticipantDepense (
                                    idUtilisateur INT,
                                    idDepense INT,
                                    PRIMARY KEY (idUtilisateur, idDepense),
                                    FOREIGN KEY (idUtilisateur) REFERENCES Utilisateurs(idUtilisateur) ON DELETE CASCADE,
                                    FOREIGN KEY (idDepense) REFERENCES Depenses(idDepense) ON DELETE CASCADE 
);

CREATE TABLE MembreEvenement (
                                 idUtilisateur INT,
                                 idEvenement INT,
                                 PRIMARY KEY (idUtilisateur, idEvenement),
                                 FOREIGN KEY (idUtilisateur) REFERENCES Utilisateurs(idUtilisateur) ON DELETE CASCADE,
                                 FOREIGN KEY (idEvenement) REFERENCES Evenements(idEvenement) ON DELETE CASCADE 
);



CREATE TABLE app_db
(
    loginProprietaire    VARCHAR(30),
    nomProprietaire      VARCHAR(30),
    prenomProprietaire   VARCHAR(30),
    emailProprietaire    VARCHAR(255),
    mdpHacheProprietaire VARCHAR(255),
    mdpProprietaire      VARCHAR(50),
    idEvenement          INT,
    codeSecretEvenement  VARCHAR(255),
    titreEvenement       VARCHAR(50),
    dateEvenement        DATETIME,
    membresEvenement     JSON,
    idDepense            INT,
    titreDepense         VARCHAR(50),
    dateDepense          DATETIME,
    montantDepense       FLOAT,
    loginPayeur          VARCHAR(30),
    nomPayeur            VARCHAR(30),
    prenomPayeur         VARCHAR(30),
    participantsDepense  JSON,
    CONSTRAINT pk_db PRIMARY KEY (loginProprietaire, idEvenement, idDepense)
);

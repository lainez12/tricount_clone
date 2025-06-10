

USE very_bad_split;

DELIMITER //
CREATE TRIGGER after_membre_evenement_delete
    AFTER DELETE ON MembreEvenement
    FOR EACH ROW
BEGIN
    DELETE FROM ParticipantDepense
    WHERE idUtilisateur = OLD.idUtilisateur
      AND idDepense IN (
        SELECT idDepense
        FROM Depenses
        WHERE idEvenement = OLD.idEvenement
    );

    DELETE FROM Depenses
    WHERE idPayeur = OLD.idUtilisateur
      AND idEvenement = OLD.idEvenement;
END//



CREATE TRIGGER before_membre_evenement_delete
    BEFORE DELETE ON MembreEvenement
    FOR EACH ROW
BEGIN
    DECLARE est_proprietaire INT;

    SELECT COUNT(*) INTO est_proprietaire
    FROM Evenements
    WHERE idEvenement = OLD.idEvenement
      AND idProprietaire = OLD.idUtilisateur;

    IF est_proprietaire > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Le propriétaire ne peut pas quitter son propre événement';
END IF;
END//

   DELIMITER ;


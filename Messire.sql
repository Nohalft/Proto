INSERT INTO FichePersonnel (utilisateur, mdp, nom, prenom, date_naissance,
                            telephone, orcid, idhal, actif)
VALUES ('Messire', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Messire',
        'Root', '1985-04-12', '0600000001', NULL, NULL,  TRUE);

INSERT INTO roleutilisateur (idrole, utilisateur)
VALUES ('AF','Messire'),
       ('GRH','Messire');

INSERT INTO Rattachement (utilisateur, structure, estResponsable)
SELECT v.utilisateur, s.idStructure, v.estResponsable
FROM (VALUES
          ('Messire','Laboratoire LISIC',True),
          ('Messire','Département Informatique',True),
          ('Messire','Département Mathématiques',True),
          ('Messire','Groupe Intelligence Artificielle',True),
          ('Messire','Groupe Réseaux',True),
          ('Messire','Groupe Algèbre',True),
          ('Messire','Groupe Statistiques',True)
     ) AS v(utilisateur, nom_structure, estResponsable)
         JOIN Structure s ON s.nom = v.nom_structure;
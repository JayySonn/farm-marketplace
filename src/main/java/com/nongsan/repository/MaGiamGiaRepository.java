package com.nongsan.repository;

import com.nongsan.entity.MaGiamGia;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.Optional;

@Repository
public interface MaGiamGiaRepository extends JpaRepository<MaGiamGia, String> {
    Optional<MaGiamGia> findByMaCode(String maCode);
}
